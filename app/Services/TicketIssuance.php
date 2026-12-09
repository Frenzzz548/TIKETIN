<?php

namespace App\Services;

use DomainException;

final class TicketIssuance
{
    public const SETTLED = "b.status = 'paid' AND p.payment_status = 'paid' AND p.paid_at IS NOT NULL
        AND p.provider = b.payment_provider AND p.amount = b.total_amount AND p.reconciliation_reason IS NULL";

    public function __construct(private readonly BookingLedger $ledger = new BookingLedger())
    {
    }

    public static function payload(string $code): string
    {
        return 'TIKETIN:1:' . hash('sha256', 'tiketin/admission/v1/' . $code);
    }

    public function recover(int $bookingId): int
    {
        return $this->ledger->atomic(fn () => $this->issueLocked($this->ledger->lockBooking($bookingId)));
    }

    /** The caller holds the event and booking locks within an open transaction. */
    public function issueLocked(array $booking, ?int $actor = null): int
    {
        if (!$this->isSettled((int) $booking['id'])) {
            return 0;
        }

        $db = $this->ledger->db;
        // Read the latest issued tickets after waiting for the event lock.
        $items = $db->query('SELECT i.id, i.quantity, a.id AS attendee_id, a.unit_number, t.id AS ticket_id
            FROM booking_items i LEFT JOIN booking_attendees a ON a.booking_item_id=i.id
            LEFT JOIN e_tickets t ON t.booking_attendee_id=a.id
            WHERE i.booking_id = ? ORDER BY i.id, a.unit_number FOR UPDATE', [$booking['id']])->getResultArray();
        $quantities = array_column($items, 'quantity', 'id');
        $units = array_sum($quantities);
        if ($units < 1 || $units !== count($items)) {
            throw new DomainException('Jumlah peserta pada pemesanan tidak cocok.');
        }
        $count = 0;
        $position = [];
        $now = $this->ledger->stamp();
        foreach ($items as $item) {
            $unit = ($position[$item['id']] ?? 0) + 1;
            $position[$item['id']] = $unit;
            if (!$item['attendee_id'] || $unit !== (int) $item['unit_number']) {
                throw new DomainException('Urutan peserta pada pemesanan tidak valid.');
            }
            if ($item['ticket_id']) {
                continue;
            }
            $code = 'ET-' . strtoupper(bin2hex(random_bytes(16)));
            $db->table('e_tickets')->insert([
                'booking_attendee_id' => $item['attendee_id'], 'event_id' => $booking['event_id'],
                'ticket_code' => $code, 'qr_token' => hash('sha256', self::payload($code)),
                'status' => 'valid', 'issued_at' => $now, 'updated_at' => $now,
            ]);
            $count++;
        }
        foreach ($quantities as $id => $quantity) {
            if ($position[$id] !== (int) $quantity) {
                throw new DomainException('Jumlah peserta per kategori tiket tidak cocok.');
            }
        }
        if ($count) {
            $this->ledger->audit($actor, 'ticket.issue', (int) $booking['id']);
        }

        return $count;
    }

    public function isSettled(int $bookingId): bool
    {
        return $this->ledger->db->query('SELECT p.id FROM bookings b JOIN payments p ON p.booking_id=b.id
            WHERE b.id = ? AND ' . self::SETTLED . ' LIMIT 1 FOR UPDATE', [$bookingId])->getRowArray() !== null;
    }
}
