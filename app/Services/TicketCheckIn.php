<?php

namespace App\Services;

use CodeIgniter\Exceptions\PageNotFoundException;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class TicketCheckIn
{
    public const MESSAGES = [
        'accepted' => 'Check-in berhasil.',
        'used' => 'Tiket sudah digunakan.',
        'not_found' => 'Tiket tidak ditemukan.',
        'invalid_payload' => 'Format kode tiket atau QR tidak valid.',
        'wrong_event' => 'Tiket terdaftar untuk event yang berbeda.',
        'not_settled' => 'Status pemesanan atau pembayaran tidak memenuhi syarat.',
        'cancelled' => 'Tiket dibatalkan.',
        'unavailable' => 'Check-in belum dibuka atau sudah ditutup.',
    ];

    public function __construct(private readonly BookingLedger $ledger = new BookingLedger())
    {
    }

    public function isOpen(array $event): bool
    {
        if (!in_array($event['status'], ['published', 'archived'], true) || $event['deleted_at']) {
            return false;
        }
        $zone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable($event['event_date'] . ' ' . $event['start_time'], $zone);
        $end = new DateTimeImmutable($event['event_date'] . ' ' . $event['end_time'], $zone);
        $minutes = max(0, min(1440, config('Tiketin')->checkInBeforeMinutes));
        $now = $this->ledger->now();

        return $now >= $start->modify("-$minutes minutes") && $now < $end;
    }

    public function check(array $actor, int $eventId, mixed $input): array
    {
        return $this->ledger->atomic(function () use ($actor, $eventId, $input): array {
            $db = $this->ledger->db;
            $account = $db->query('SELECT status, role_id, session_version FROM users WHERE id = ? LOCK IN SHARE MODE', [$actor['id']])->getRowArray();
            if ($actor['role_name'] !== 'officer' || !$account || $account['status'] !== 'active'
                || (int) $account['role_id'] !== (int) $actor['role_id']
                || (int) $account['session_version'] !== (int) $actor['session_version']) {
                throw new DomainException('Sesi petugas tidak berlaku.');
            }
            $event = $this->ledger->lockEvent($eventId);
            if (!$db->query('SELECT id FROM event_officers WHERE event_id = ? AND officer_id = ? FOR UPDATE',
                [$eventId, $actor['id']])->getRowArray()) {
                throw PageNotFoundException::forPageNotFound();
            }

            $input = is_string($input) && strlen($input) <= 100 ? trim($input) : '';
            if (preg_match('/\ATIKETIN:1:[a-f0-9]{64}\z/D', $input)) {
                $payload = $input;
            } elseif (preg_match('/\AET-[A-F0-9]{32}\z/iD', $input)) {
                $payload = TicketIssuance::payload(strtoupper($input));
            } else {
                return ['code' => 'invalid_payload'];
            }
            $ticket = $db->table('e_tickets t')->select('t.id, t.event_id, i.booking_id')
                ->join('booking_attendees a', 'a.id=t.booking_attendee_id')->join('booking_items i', 'i.id=a.booking_item_id')
                ->where('t.qr_token', hash('sha256', $payload))->get()->getRowArray();
            if (!$ticket) {
                return ['code' => 'not_found'];
            }
            if ((int) $ticket['event_id'] !== $eventId) {
                return ['code' => 'wrong_event'];
            }

            $this->ledger->lockBooking((int) $ticket['booking_id']);
            $settled = (new TicketIssuance($this->ledger))->isSettled((int) $ticket['booking_id']);
            $current = $db->query('SELECT status FROM e_tickets WHERE id = ? FOR UPDATE', [$ticket['id']])->getRowArray();
            $history = $db->table('check_ins')->select('checkin_time')->where('e_ticket_id', $ticket['id'])->get()->getRowArray();
            if ($history || $current['status'] === 'used') {
                return ['code' => 'used', 'time' => $history['checkin_time'] ?? null];
            }
            if ($current['status'] === 'cancelled') {
                return ['code' => 'cancelled'];
            }
            if (!$settled) {
                return ['code' => 'not_settled'];
            }
            if (!$this->isOpen($event)) {
                return ['code' => 'unavailable'];
            }

            $now = $this->ledger->stamp();
            $db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'], 'event_id' => $eventId, 'officer_id' => $actor['id'], 'checkin_time' => $now,
            ]);
            $checkInId = (int) $db->insertID();
            $db->table('e_tickets')->where('id', $ticket['id'])->update(['status' => 'used', 'updated_at' => $now]);
            $this->ledger->audit((int) $actor['id'], 'ticket.check_in', $checkInId, 'check_ins');

            return ['code' => 'accepted', 'time' => $now];
        });
    }
}
