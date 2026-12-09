<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Throwable;

final class BookingLedger
{
    public readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null, private readonly ?DateTimeImmutable $clock = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function now(): DateTimeImmutable
    {
        $zone = new DateTimeZone('Asia/Jakarta');

        return $this->clock?->setTimezone($zone) ?? new DateTimeImmutable('now', $zone);
    }

    public function stamp(): string
    {
        return $this->now()->format('Y-m-d H:i:s');
    }

    public function atomic(callable $action): mixed
    {
        for ($attempt = 0; ; $attempt++) {
            if (!$this->db->transException(true)->transBegin()) {
                throw new \RuntimeException('Transaksi pemesanan tidak dapat dimulai.');
            }
            try {
                $result = $action();
                if (!$this->db->transStatus() || !$this->db->transCommit()) {
                    throw new \RuntimeException('Transaksi pemesanan gagal disimpan.');
                }

                return $result;
            } catch (Throwable $failure) {
                $this->db->transRollback();
                $this->db->resetTransStatus();
                if ($attempt < 2 && $failure instanceof DatabaseException && in_array((int) $failure->getCode(), [1205, 1213], true)) {
                    usleep(random_int(12000, 50000) * ($attempt + 1));
                    continue;
                }
                throw $failure;
            }
        }
    }

    public function customer(array $actor): void
    {
        $row = $this->db->query('SELECT status, role_id, session_version FROM users WHERE id = ? LOCK IN SHARE MODE', [$actor['id']])->getRowArray();
        if ($actor['role_name'] !== 'customer' || !$row || $row['status'] !== 'active'
            || (string) $row['role_id'] !== (string) $actor['role_id']
            || (string) $row['session_version'] !== (string) $actor['session_version']) {
            throw new DomainException('Sesi pelanggan tidak berlaku.');
        }
    }

    public function lockEvent(int $eventId): array
    {
        return $this->db->query('SELECT * FROM events WHERE id = ? FOR UPDATE', [$eventId])->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    public function lockBooking(int $id): array
    {
        $eventId = $this->db->table('bookings')->select('event_id')->getWhere(['id' => $id])->getRow()?->event_id;
        if (!$eventId) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->lockEvent((int) $eventId);

        return $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$id])->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    public function activePayment(int $id): ?array
    {
        return $this->db->query("SELECT * FROM payments WHERE booking_id = ? AND payment_status = 'pending' ORDER BY id DESC LIMIT 1 FOR UPDATE", [$id])->getRowArray();
    }

    public function lockPayment(int $id, int $booking): array
    {
        return $this->db->query('SELECT * FROM payments WHERE id = ? AND booking_id = ? FOR UPDATE', [$id, $booking])->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    public function move(array $booking, bool $sold): void
    {
        if ($booking['status'] !== 'pending' || !$booking['request_key']) {
            throw new DomainException('Kepemilikan reservasi tidak dapat diverifikasi.');
        }
        $items = $this->db->table('booking_items')->where('booking_id', $booking['id'])->orderBy('ticket_category_id')->get()->getResultArray();
        if (!$items) {
            throw new DomainException('Reservasi tidak memiliki rincian tiket.');
        }
        foreach ($items as $item) {
            $qty = (int) $item['quantity'];
            $increment = $sold ? ', sold_qty = sold_qty + ?' : '';
            $binds = $sold ? [$qty, $qty] : [$qty];
            $this->db->query("UPDATE ticket_categories SET reserved_qty = reserved_qty - ?$increment
                WHERE id = ? AND event_id = ? AND reserved_qty >= ?", [...$binds, $item['ticket_category_id'], $booking['event_id'], $qty]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('Stok reservasi tidak konsisten. Hubungi administrator.');
            }
        }
    }

    public function bookingStatus(int $id, string $status): void
    {
        $this->db->table('bookings')->where('id', $id)->update(['status' => $status, 'close_intent' => null, 'updated_at' => $this->stamp()]);
    }

    public function audit(?int $actor, string $activity, int $id, string $table = 'bookings'): void
    {
        $this->db->table('activity_logs')->insert([
            'user_id' => $actor, 'activity' => $activity, 'description' => "$table.id=$id", 'created_at' => $this->stamp(),
        ]);
    }

    public function log(int $payment, array $evidence, ?string $key = null): void
    {
        $this->db->table('payment_logs')->insert([
            'payment_id' => $payment, 'gateway_event_id' => $key, 'payload' => json_encode($evidence, JSON_THROW_ON_ERROR),
            'signature_valid' => (int) ($key !== null), 'received_at' => $this->stamp(), 'processed_at' => $this->stamp(),
        ]);
    }
}
