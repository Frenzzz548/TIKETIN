<?php

namespace App\Services;

use App\Services\Payments\MidtransSandboxPaymentProvider;
use App\Services\Payments\SimulationPaymentProvider;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Payment;
use DomainException;
use RuntimeException;

final class PaymentService
{
    private readonly Payment $config;
    private readonly MidtransSandboxPaymentProvider $midtrans;

    public function __construct(private readonly BookingLedger $ledger = new BookingLedger(), ?MidtransSandboxPaymentProvider $midtrans = null)
    {
        $this->config = config(Payment::class);
        $this->midtrans = $midtrans ?? new MidtransSandboxPaymentProvider($this->config);
    }

    public function settleFree(array $booking): string
    {
        if ($booking['payment_provider'] !== 'free' || Rupiah::cents($booking['total_amount']) !== 0) {
            throw new DomainException('Penyelesaian internal hanya berlaku untuk tiket gratis.');
        }
        $payment = $this->insert($booking, 'free', 'internal', 'FR-');
        $this->settle($booking, $payment, ['state' => 'settlement'], (int) $booking['user_id']);
        $this->ledger->log((int) $payment['id'], ['state' => 'settlement', 'amount' => '0.00', 'provider' => 'free']);

        return 'paid';
    }

    public function initiate(array $actor, int $bookingId, string $method, bool $useSimulation): void
    {
        if (!isset(SimulationPaymentProvider::METHODS[$method])) {
            throw new DomainException('Pilih metode pembayaran yang tersedia.');
        }
        $attempt = $this->ledger->atomic(function () use ($actor, $bookingId, $method, $useSimulation) {
            $this->ledger->customer($actor);
            $booking = $this->owned($actor, $bookingId);
            $this->assertOpen($booking);
            if ($this->ledger->activePayment($bookingId)) {
                return null;
            }
            if ($this->hasExceptions($bookingId)) {
                throw new DomainException('Pembayaran sedang diperiksa administrator.');
            }
            $provider = $booking['payment_provider'];
            if ($useSimulation && $provider === 'midtrans') {
                (new SimulationPaymentProvider($this->config))->assertEnabled();
                $history = $this->ledger->db->query('SELECT id FROM payments WHERE booking_id = ? LIMIT 1 FOR UPDATE', [$bookingId])->getRowArray();
                if ($history) {
                    throw new DomainException('Penyedia sudah terikat pada riwayat percobaan pembayaran.');
                }
                $provider = 'simulation';
                $this->ledger->db->table('bookings')->where('id', $bookingId)->update(['payment_provider' => $provider]);
            }
            $reference = ($provider === 'midtrans' ? 'MT-' : 'SIM-') . strtoupper(bin2hex(random_bytes(12)));
            $payload = null;
            if ($provider === 'midtrans') {
                $payload = $this->midtrans->payload($booking, $this->items($bookingId), $reference, $method, $actor, $this->ledger->now());
            } elseif ($provider === 'simulation') {
                (new SimulationPaymentProvider($this->config))->assertEnabled();
            } else {
                throw new DomainException('Penyedia pembayaran pemesanan ini tidak tersedia.');
            }
            $retry = $this->ledger->db->query('SELECT id FROM payments WHERE booking_id = ? LIMIT 1 FOR UPDATE', [$bookingId])->getRowArray();
            $payment = $this->insert($booking, $provider, $method, $reference, true);
            $this->ledger->audit((int) $actor['id'], $retry ? 'payment.retry' : 'payment.attempt', (int) $payment['id'], 'payments');

            return $payload === null ? null : [$payment, $payload];
        });
        if ($attempt === null) {
            return;
        }

        [$payment, $payload] = $attempt;
        try {
            $url = $this->midtrans->create($payload);
        } catch (RuntimeException | DomainException) {
            $this->unavailable($payment, 'creation_unknown');
            throw new DomainException('Hasil pembukaan Snap sedang diperiksa. Reservasi tetap ditahan.');
        }
        $this->ledger->atomic(function () use ($payment, $url) {
            $this->ledger->lockBooking((int) $payment['booking_id']);
            $fresh = $this->ledger->lockPayment((int) $payment['id'], (int) $payment['booking_id']);
            $data = ['checkout_url' => $url, 'updated_at' => $this->ledger->stamp()];
            if ($fresh['payment_status'] === 'pending' && $fresh['provider_state'] === 'creating') {
                $data['provider_state'] = 'snap_ready';
                $data['reconciliation_reason'] = null;
            }
            $this->ledger->db->table('payments')->where('id', $payment['id'])->update($data);
            $this->ledger->log((int) $payment['id'], ['state' => 'snap_ready', 'provider' => 'midtrans']);
        });
    }

    public function simulate(array $actor, int $bookingId, int $paymentId, bool $success): string
    {
        return $this->ledger->atomic(function () use ($actor, $bookingId, $paymentId, $success) {
            $this->ledger->customer($actor);
            $booking = $this->owned($actor, $bookingId);
            $payment = $this->ledger->lockPayment($paymentId, $bookingId);
            $outcome = (new SimulationPaymentProvider($this->config))->outcome($payment, $success);
            if ($success && $payment['payment_status'] === 'paid' && $booking['status'] === 'paid') {
                return 'paid';
            }
            $this->assertOpen($booking);
            if ($payment['payment_status'] !== 'pending') {
                throw new DomainException('Percobaan ini sudah ditutup. Gunakan percobaan aktif.');
            }
            if ($success) {
                $this->settle($booking, $payment, $outcome, (int) $actor['id']);
            } else {
                $this->update($payment, ['payment_status' => 'failed', 'provider_state' => 'failure']);
                $this->ledger->audit((int) $actor['id'], 'payment.failed', $paymentId, 'payments');
            }
            $this->ledger->log($paymentId, $outcome + ['provider' => 'simulation']);

            return $success ? 'paid' : 'failed';
        });
    }

    public function close(int $bookingId, string $action, ?array $actor = null, ?int $operatorId = null): string
    {
        if (!in_array($action, ['expired', 'cancelled'], true) || ($action === 'cancelled' && $actor === null)) {
            throw new DomainException('Tindakan pemesanan tidak valid.');
        }
        $auditActor = $actor ? (int) $actor['id'] : $operatorId;
        $payment = $this->ledger->atomic(function () use ($bookingId, $action, $actor, $auditActor) {
            if ($actor !== null) {
                $this->ledger->customer($actor);
            }
            $booking = $actor ? $this->owned($actor, $bookingId) : $this->ledger->lockBooking($bookingId);
            if ($booking['status'] !== 'pending' || !$booking['request_key']
                || ($action === 'expired' && $this->ledger->stamp() < $booking['expired_at'])) {
                return null;
            }
            $intent = $booking['close_intent'] ?? ($this->ledger->stamp() >= $booking['expired_at'] ? 'expired' : $action);
            $this->ledger->db->table('bookings')->where('id', $bookingId)->update(['close_intent' => $intent, 'updated_at' => $this->ledger->stamp()]);
            $payment = $this->ledger->activePayment($bookingId);
            if ($payment && $payment['provider'] === 'midtrans') {
                return $payment;
            }
            $booking['close_intent'] = $intent;
            $this->finishLocked($booking, $payment, $auditActor);

            return null;
        });
        if ($payment) {
            $this->reconcile($payment, true, $auditActor);
        }

        return $this->ledger->db->table('bookings')->getWhere(['id' => $bookingId])->getRow()->status;
    }

    public function refresh(array $payment, ?int $actor = null): string
    {
        return $this->reconcile($payment, false, $actor);
    }

    public function notification(array $body): bool
    {
        if (!$this->midtrans->signature($body)) {
            return false;
        }
        $payment = $this->ledger->db->table('payments')->getWhere([
            'provider' => 'midtrans', 'payment_reference' => $body['order_id'],
        ])->getRowArray();
        if (!$payment || Rupiah::cents($body['gross_amount']) !== Rupiah::cents($payment['amount'])) {
            return false;
        }
        $key = 'mt:' . hash('sha256', json_encode([
            $body['order_id'], $body['status_code'], $body['gross_amount'], $body['transaction_status'],
        ], JSON_THROW_ON_ERROR));
        if ($this->ledger->db->table('payment_logs')->where('gateway_event_id', $key)->countAllResults()) {
            return true;
        }
        $result = $this->reconcile($payment, false, null, $key, $body['transaction_status']);
        if ($result === 'unavailable') {
            throw new RuntimeException('Status Midtrans belum dapat diperiksa.');
        }

        return true;
    }

    public function items(int $bookingId): array
    {
        return $this->ledger->db->table('booking_items')->select('booking_items.*, ticket_categories.ticket_name')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')->where('booking_id', $bookingId)
            ->orderBy('ticket_category_id')->get()->getResultArray();
    }

    private function reconcile(array $payment, bool $close, ?int $actor, ?string $key = null, ?string $notified = null): string
    {
        if ($payment['provider'] !== 'midtrans') {
            return $payment['payment_status'];
        }
        $booking = $this->ledger->db->table('bookings')->getWhere(['id' => $payment['booking_id']])->getRowArray();
        $close = $close || ($booking['status'] === 'pending' && $booking['close_intent'] !== null);
        try {
            $status = $this->midtrans->status($payment['payment_reference']);
            if ($close && $payment['payment_status'] === 'pending'
                && ($status === null || ($status['state'] === 'pending' && Rupiah::cents($status['amount']) === Rupiah::cents($payment['amount'])))) {
                $status = $this->midtrans->close($payment, $status);
            }
            if ($status !== null) {
                Rupiah::cents($status['amount']);
            }
        } catch (RuntimeException | DomainException) {
            $this->unavailable($payment, 'status_unavailable');
            return 'unavailable';
        }
        if ($status === null) {
            if ($close || !$payment['checkout_url'] || $key !== null) {
                $this->unavailable($payment, $close ? 'close_unconfirmed' : 'order_unconfirmed');
            }

            return $key !== null ? 'unavailable' : 'pending';
        }
        if (($notified === 'settlement' && $status['state'] === 'pending')
            || (in_array($notified, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)
                && in_array($status['state'], ['pending', 'settlement'], true))) {
            // A signed terminal notification can arrive before the status endpoint catches up.
            return 'unavailable';
        }

        return $this->ledger->atomic(function () use ($payment, $status, $actor, $key) {
            $booking = $this->ledger->lockBooking((int) $payment['booking_id']);
            $fresh = $this->ledger->lockPayment((int) $payment['id'], (int) $booking['id']);
            if ($key !== null && $this->ledger->db->query('SELECT id FROM payment_logs WHERE gateway_event_id = ? FOR UPDATE', [$key])->getRowArray()) {
                return $fresh['payment_status'];
            }
            $reason = $this->applyExternal($booking, $fresh, $status, $actor);
            $resolved = $this->ledger->lockPayment((int) $fresh['id'], (int) $booking['id']);
            if ($key !== null || $fresh['provider_state'] !== $resolved['provider_state']
                || $fresh['reconciliation_reason'] !== $resolved['reconciliation_reason']) {
                $this->ledger->log((int) $fresh['id'], [
                    'provider' => 'midtrans', 'state' => $status['state'], 'amount' => $status['amount'],
                    'external_id' => $status['external_id'] ?? null, 'reason' => $reason,
                ], $key);
            }
            if ($actor !== null) {
                $this->ledger->audit($actor, 'payment.reconcile', (int) $fresh['id'], 'payments');
            }
            if ($booking['status'] === 'pending' && $booking['close_intent'] && $resolved['payment_status'] !== 'paid') {
                $active = $resolved['payment_status'] === 'pending' ? $resolved : $this->ledger->activePayment((int) $booking['id']);
                $this->finishLocked($booking, $active, $actor);
            }

            return $resolved['payment_status'];
        });
    }

    private function applyExternal(array $booking, array $payment, array $status, ?int $actor): ?string
    {
        $state = $status['state'];
        $changes = ['provider_state' => $state, 'reconciled_at' => $this->ledger->stamp()];
        $reason = null;
        if (Rupiah::cents($status['amount']) !== Rupiah::cents($payment['amount'])
            || Rupiah::cents($payment['amount']) !== Rupiah::cents($booking['total_amount'])) {
            $reason = 'amount_mismatch';
        } elseif ($payment['external_transaction_id'] && isset($status['external_id']) && $payment['external_transaction_id'] !== $status['external_id']) {
            $reason = 'transaction_mismatch';
        } elseif (in_array($state, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
            $reason = 'refund_or_chargeback';
        } elseif ($state === 'settlement') {
            if ($payment['payment_status'] === 'paid' && $booking['status'] === 'paid') {
                return $payment['reconciliation_reason'];
            }
            if ($booking['status'] === 'paid') {
                $reason = 'duplicate_settlement';
            } elseif ($booking['status'] !== 'pending' || $payment['payment_status'] !== 'pending') {
                $reason = 'late_settlement';
            } elseif (!($status['eligible'] ?? false)) {
                $reason = 'unsupported_settlement';
            } elseif (($status['settled_at'] ?? $this->ledger->stamp()) >= $booking['expired_at']) {
                $reason = 'late_settlement';
            } else {
                $this->settle($booking, $payment, $status, $actor);
                return null;
            }
        } elseif ($payment['payment_status'] !== 'pending') {
            // A response fetched earlier may arrive after a newer terminal observation.
            return $payment['reconciliation_reason'];
        } elseif (!$this->transient($payment['reconciliation_reason'])) {
            return $payment['reconciliation_reason'];
        } elseif (in_array($state, ['cancel', 'expire', 'deny', 'failure', 'snap_cancelled'], true)) {
            $changes['payment_status'] = $state === 'expire' ? 'expired' : 'failed';
        } elseif ($state !== 'pending') {
            $reason = 'unknown_provider_state';
        }
        $changes['reconciliation_reason'] = $reason;
        if (isset($status['external_id']) && $reason !== 'transaction_mismatch') {
            $changes['external_transaction_id'] = $status['external_id'];
        }
        $this->update($payment, $changes);
        if ($reason && $reason !== $payment['reconciliation_reason']) {
            $this->ledger->audit($actor, 'payment.exception', (int) $payment['id'], 'payments');
        }

        return $reason;
    }

    private function settle(array $booking, array $payment, array $outcome, ?int $actor): void
    {
        if ($booking['status'] !== 'pending' || $payment['payment_status'] !== 'pending'
            || (int) $payment['booking_id'] !== (int) $booking['id']
            || $payment['provider'] !== $booking['payment_provider']
            || Rupiah::cents($payment['amount']) !== Rupiah::cents($booking['total_amount'])
            || Rupiah::cents($outcome['amount'] ?? $payment['amount']) !== Rupiah::cents($payment['amount'])) {
            throw new DomainException('Pembayaran tidak cocok dengan pemesanan.');
        }
        $this->ledger->move($booking, true);
        $this->update($payment, [
            'payment_status' => 'paid', 'provider_state' => 'settlement',
            'paid_at' => $outcome['settled_at'] ?? $this->ledger->stamp(), 'reconciliation_reason' => null,
            'external_transaction_id' => $outcome['external_id'] ?? null, 'reconciled_at' => $this->ledger->stamp(),
            'payment_method' => $outcome['method'] ?? $payment['payment_method'],
        ]);
        $this->ledger->bookingStatus((int) $booking['id'], 'paid');
        $this->ledger->audit($actor, 'payment.settle', (int) $payment['id'], 'payments');
        (new TicketIssuance($this->ledger))->issueLocked($booking, $actor);
    }

    private function finishLocked(array $booking, ?array $payment, ?int $actor): void
    {
        if (($payment && $payment['provider'] !== 'simulation') || $this->hasExceptions((int) $booking['id'])) {
            return;
        }
        if ($payment) {
            $this->update($payment, ['payment_status' => 'expired', 'provider_state' => $booking['close_intent']]);
            $this->ledger->log((int) $payment['id'], ['state' => $booking['close_intent'], 'provider' => 'simulation']);
        }
        $this->ledger->move($booking, false);
        $this->ledger->bookingStatus((int) $booking['id'], $booking['close_intent']);
        $this->ledger->audit($actor, 'booking.' . $booking['close_intent'], (int) $booking['id']);
    }

    private function unavailable(array $payment, string $reason): void
    {
        $this->ledger->atomic(function () use ($payment, $reason) {
            $this->ledger->lockBooking((int) $payment['booking_id']);
            $fresh = $this->ledger->lockPayment((int) $payment['id'], (int) $payment['booking_id']);
            if ($fresh['payment_status'] === 'pending' && $this->transient($fresh['reconciliation_reason'])) {
                $changed = $fresh['reconciliation_reason'] !== $reason;
                $this->update($fresh, ['reconciliation_reason' => $reason, 'reconciled_at' => $this->ledger->stamp()]);
                if ($changed) {
                    $this->ledger->log((int) $fresh['id'], ['reason' => $reason, 'provider' => 'midtrans']);
                    $this->ledger->audit(null, 'payment.exception', (int) $fresh['id'], 'payments');
                }
            }
        });
    }

    private function hasExceptions(int $bookingId): bool
    {
        return $this->ledger->db->query('SELECT id FROM payments WHERE booking_id = ? AND reconciliation_reason IS NOT NULL LIMIT 1 FOR UPDATE', [$bookingId])->getRowArray() !== null;
    }

    private function transient(?string $reason): bool
    {
        return in_array($reason, [null, 'creation_unknown', 'status_unavailable', 'close_unconfirmed', 'order_unconfirmed', 'unknown_provider_state'], true);
    }

    private function insert(array $booking, string $provider, string $method, string $reference, bool $completeReference = false): array
    {
        $payment = [
            'booking_id' => $booking['id'], 'payment_reference' => $completeReference ? $reference : $reference . strtoupper(bin2hex(random_bytes(12))),
            'provider' => $provider, 'payment_method' => $method, 'amount' => $booking['total_amount'],
            'payment_status' => 'pending', 'provider_state' => $provider === 'midtrans' ? 'creating' : 'pending',
            'created_at' => $this->ledger->stamp(), 'updated_at' => $this->ledger->stamp(),
        ];
        $this->ledger->db->table('payments')->insert($payment);

        return $payment + ['id' => $this->ledger->db->insertID()];
    }

    private function update(array $payment, array $data): void
    {
        $this->ledger->db->table('payments')->where('id', $payment['id'])->update($data + ['updated_at' => $this->ledger->stamp()]);
    }

    private function owned(array $actor, int $booking): array
    {
        $row = $this->ledger->lockBooking($booking);
        if ((int) $row['user_id'] !== (int) $actor['id']) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $row;
    }

    private function assertOpen(array $booking): void
    {
        if ($booking['status'] !== 'pending' || !$booking['request_key'] || $booking['close_intent'] !== null
            || $this->ledger->stamp() >= $booking['expired_at']) {
            throw new DomainException('Pemesanan tidak dapat memulai pembayaran. Periksa status terbaru.');
        }
    }
}
