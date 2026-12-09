<?php

namespace App\Services;

use CodeIgniter\Exceptions\PageNotFoundException;

final class TicketRead
{
    public const LABELS = ['valid' => 'Siap digunakan', 'used' => 'Sudah digunakan', 'cancelled' => 'Tidak berlaku'];

    public function __construct(private readonly array $actor)
    {
    }

    public static function state(array $ticket): string
    {
        return $ticket['status'] === 'valid' && !$ticket['settled'] ? 'cancelled' : $ticket['status'];
    }

    private function scope()
    {
        $db = db_connect();
        $query = $db->table('e_tickets t')->join('booking_attendees a', 'a.id=t.booking_attendee_id')
            ->join('booking_items i', 'i.id=a.booking_item_id')->join('bookings b', 'b.id=i.booking_id')
            ->join('events e', 'e.id=t.event_id')->join('ticket_categories tc', 'tc.id=i.ticket_category_id')
            ->join('check_ins c', 'c.e_ticket_id=t.id', 'left')
            ->join('users officer', 'officer.id=c.officer_id', 'left')
            ->select('(EXISTS (SELECT 1 FROM payments p WHERE p.booking_id=b.id AND ' . TicketIssuance::SETTLED . ')) AS settled', false)
            ->select('t.id, t.status, e.event_name, e.event_date, e.start_time, e.venue, e.address,
                e.poster, e.poster_alt, a.attendee_name, tc.ticket_name, c.checkin_time, officer.name AS officer_name,
                b.booking_code, b.payment_provider');

        return match ($this->actor['role_name']) {
            'customer' => $query->where('b.user_id', $this->actor['id']),
            'organizer' => $query->where('e.organizer_id', $this->actor['id']),
            'officer' => $query->join('event_officers eo', 'eo.event_id=e.id')->where('eo.officer_id', $this->actor['id']),
            'admin' => $query,
            default => $query->where('1=0', null, false),
        };
    }

    public function customerTicket(int $id): array
    {
        if ($this->actor['role_name'] !== 'customer') {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->scope()->select('t.ticket_code, t.qr_token')->where('t.id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    public function page(int $page, string $search = '', string $bookingCode = '', ?int $eventId = null): array
    {
        $query = $this->scope();
        if ($this->actor['role_name'] === 'customer') {
            $query->select('t.ticket_code');
            if ($search !== '') {
                $query->groupStart()->like('e.event_name', $search)->orLike('a.attendee_name', $search)->groupEnd();
            }
            if ($bookingCode !== '') {
                $query->where('b.booking_code', $bookingCode);
            }
        }
        if ($eventId !== null) {
            $query->where('t.event_id', $eventId);
        }
        $total = $query->countAllResults(false);
        $page = max(1, min($page, (int) ceil($total / 12)));

        return ['rows' => $query->orderBy('t.id', 'DESC')->get(12, ($page - 1) * 12)->getResultArray(),
            'page' => $page, 'total' => $total];
    }

    public function counts(int $eventId): array
    {
        $scope = $this->scope()->where('t.event_id', $eventId)->getCompiledSelect();
        $result = db_connect()->query("SELECT COUNT(*) AS issued,
            COALESCE(SUM(checkin_time IS NOT NULL), 0) AS checked,
            COALESCE(SUM(status='valid' AND settled AND checkin_time IS NULL),0) AS remaining
            FROM ($scope) tickets")->getRowArray();

        return array_map('intval', $result);
    }

    public function recentCheckIns(int $eventId): array
    {
        return $this->scope()->where('t.event_id', $eventId)->where('c.id IS NOT NULL', null, false)
            ->orderBy('c.checkin_time', 'DESC')->orderBy('c.id', 'DESC')->get(5)->getResultArray();
    }

    public function customerSummary(): array
    {
        $db = db_connect();
        $query = $this->scope()->select('TIMESTAMP(e.event_date,e.end_time) AS end_at', false)->getCompiledSelect();
        $now = $db->escape((new BookingLedger())->stamp());
        $counts = $db->table("($query) t")->select("COUNT(*) AS total, COALESCE(SUM(status='valid' AND settled AND end_at>$now),0) AS active,
            COALESCE(SUM(status='used'),0) AS used", false)->get()->getRowArray();

        return array_map('intval', $counts);
    }
}
