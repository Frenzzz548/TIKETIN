<?php

namespace App\Services\Payments;

use App\Services\Rupiah;
use CodeIgniter\HTTP\CURLRequest;
use Config\Payment;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use RuntimeException;
use Throwable;

final class MidtransSandboxPaymentProvider
{
    private const SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    private const CORE = 'https://api.sandbox.midtrans.com/v2/';
    private const CHANNELS = ['va' => ['bni_va'], 'qris' => ['gopay'], 'ewallet' => ['gopay', 'shopeepay']];
    private const LIMITS = ['va' => PHP_INT_MAX, 'qris' => 10000000, 'ewallet' => 20000000];

    public function __construct(private readonly Payment $config, private readonly ?CURLRequest $client = null)
    {
    }

    public function payload(array $booking, array $items, string $reference, string $method, array $customer, DateTimeImmutable $now): array
    {
        $this->enabled();
        $total = self::integer($booking['total_amount']);
        if (!isset(self::CHANNELS[$method]) || $total < 1 || $total > self::LIMITS[$method]) {
            throw new DomainException('Nominal belum didukung untuk kanal Sandbox ini. Pilih kanal lain atau simulasi bila tersedia.');
        }
        $deadline = new DateTimeImmutable($booking['expired_at'], new DateTimeZone('Asia/Jakarta'));
        $minutes = (int) floor(($deadline->getTimestamp() - $now->getTimestamp() - 12) / 60);
        if ($minutes < 5) {
            throw new DomainException('Sisa waktu tidak cukup untuk membuka sesi Midtrans Sandbox.');
        }
        $lines = array_map(static fn (array $item): array => [
            'id' => (string) $item['ticket_category_id'], 'price' => self::integer($item['unit_price']),
            'quantity' => (int) $item['quantity'], 'name' => mb_substr($item['ticket_name'], 0, 50),
        ], $items);
        if (array_sum(array_map(static fn (array $line) => $line['price'] * $line['quantity'], $lines)) !== $total) {
            throw new DomainException('Rincian tiket tidak cocok dengan nominal transaksi.');
        }
        $return = site_url('customer/bookings/' . $booking['booking_code'] . '/payment');

        return [
            'transaction_details' => ['order_id' => $reference, 'gross_amount' => $total],
            'item_details' => $lines, 'enabled_payments' => self::CHANNELS[$method],
            'customer_details' => ['first_name' => mb_substr($customer['name'], 0, 40), 'email' => $customer['email']],
            'callbacks' => ['finish' => $return, 'error' => $return],
            'page_expiry' => ['duration' => $minutes, 'unit' => 'minute'],
            'expiry' => ['start_time' => $now->format('Y-m-d H:i:s O'), 'duration' => $minutes, 'unit' => 'minute'],
        ];
    }

    public function create(array $payload): string
    {
        [$code, $body] = $this->request('POST', self::SNAP, $payload);
        $url = $body['redirect_url'] ?? null;
        $token = $body['token'] ?? null;
        if ($code < 200 || $code >= 300 || !is_string($url) || !is_string($token) || self::token($url) !== $token) {
            throw new RuntimeException('Hasil inisiasi Midtrans belum dapat dipastikan.');
        }

        return $url;
    }

    public static function token(?string $url): ?string
    {
        return preg_match('~\Ahttps://app\.sandbox\.midtrans\.com/snap/v[12]/vtweb/([a-zA-Z0-9_-]{8,100})\z~D', $url ?? '', $match) ? $match[1] : null;
    }

    public function status(string $reference): ?array
    {
        [$code, $body] = $this->request('GET', self::CORE . rawurlencode($reference) . '/status');
        if (in_array($code, [200, 404], true) && (string) ($body['status_code'] ?? '') === '404') {
            return null;
        }
        if ($code !== 200 || ($body['order_id'] ?? null) !== $reference || !is_string($body['gross_amount'] ?? null)
            || !is_string($body['transaction_status'] ?? null)) {
            throw new RuntimeException('Status otoritatif Midtrans belum dapat diverifikasi.');
        }
        $state = $body['transaction_status'];
        $id = $body['transaction_id'] ?? null;
        if (!preg_match('/\A[a-z_]{1,40}\z/D', $state) || !is_string($id) || !preg_match('/\A[a-zA-Z0-9_-]{1,120}\z/D', $id)) {
            throw new RuntimeException('Identitas atau status transaksi Midtrans tidak dapat diverifikasi.');
        }
        $type = $body['payment_type'] ?? '';
        $settledAt = $body['settlement_time'] ?? null;
        $validTime = is_string($settledAt) ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $settledAt, new DateTimeZone('Asia/Jakarta')) : false;

        return [
            'state' => $state, 'amount' => $body['gross_amount'], 'external_id' => $id,
            'eligible' => (string) ($body['status_code'] ?? '') === '200'
                && in_array($type, ['bank_transfer', 'gopay', 'qris', 'shopeepay'], true)
                && ($body['fraud_status'] ?? 'accept') === 'accept',
            'settled_at' => $validTime && $validTime->format('Y-m-d H:i:s') === $settledAt ? $settledAt : null,
            'method' => match ($type) { 'bank_transfer' => 'va', 'qris' => 'qris', 'gopay', 'shopeepay' => 'ewallet', default => null },
        ];
    }

    public function close(array $payment, ?array $status): ?array
    {
        $reference = $payment['payment_reference'];
        if (($status['state'] ?? null) === 'pending') {
            $this->request('POST', self::CORE . rawurlencode($reference) . '/cancel');

            return $this->status($reference);
        }
        if ($status === null && ($token = self::token($payment['checkout_url'] ?? null))) {
            [$code, $body] = $this->request('POST', self::SNAP . '/' . rawurlencode($token) . '/cancel');
            $proof = ($code >= 200 && $code < 300 && is_string($body['canceled_at'] ?? null))
                || ($code >= 400 && $code < 500 && in_array('token already canceled', (array) ($body['error_messages'] ?? []), true));
            $after = $this->status($reference);
            if ($after === null && $proof) {
                return ['state' => 'snap_cancelled', 'amount' => $payment['amount']];
            }

            return $after;
        }

        return $status;
    }

    public function signature(array $body): bool
    {
        if (!$this->config->sandboxAvailable()) {
            return false;
        }
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $field) {
            if (!is_string($body[$field] ?? null) || strlen($body[$field]) > 128) {
                return false;
            }
        }
        if (!preg_match('/\A[a-f0-9]{128}\z/D', $body['signature_key'])
            || !preg_match('/\A[0-9]{3}\z/D', $body['status_code'])
            || !preg_match('/\A[a-z_]{1,40}\z/D', $body['transaction_status'])
            || !preg_match('/\A[a-zA-Z0-9_.~-]{1,50}\z/D', $body['order_id'])) {
            return false;
        }

        return hash_equals(hash('sha512', $body['order_id'] . $body['status_code'] . $body['gross_amount'] . $this->config->serverKey), $body['signature_key']);
    }

    private function enabled(): void
    {
        if (!$this->config->sandboxAvailable()) {
            throw new DomainException('Kredensial Midtrans Sandbox belum tersedia.');
        }
    }

    private static function integer(string $amount): int
    {
        $value = Rupiah::cents($amount);
        if ($value % 100 !== 0) {
            throw new DomainException('Midtrans Sandbox memerlukan harga tiket dalam rupiah bulat. Gunakan simulasi bila tersedia.');
        }

        return intdiv($value, 100);
    }

    private function request(string $method, string $url, ?array $payload = null): array
    {
        $this->enabled();
        $options = [
            'auth' => [$this->config->serverKey, '', 'basic'],
            'headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
            'connect_timeout' => 3, 'timeout' => 8, 'verify' => true, 'http_errors' => false, 'allow_redirects' => false,
        ];
        if ($payload !== null) {
            $options['json'] = $payload;
        }
        try {
            $response = ($this->client ?? single_service('curlrequest'))->request($method, $url, $options);
            $body = json_decode($response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new RuntimeException('Midtrans Sandbox tidak dapat dihubungi atau responsnya tidak dapat dipastikan.');
        }
        if (!is_array($body)) {
            throw new RuntimeException('Respons Midtrans Sandbox tidak valid.');
        }

        return [$response->getStatusCode(), $body];
    }
}
