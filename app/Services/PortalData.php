<?php

namespace App\Services;

final class PortalData
{
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function eventsFor(array $actor)
    {
        $events = $this->db->table('events')->where('events.deleted_at', null);
        return match ($actor['role_name']) {
            'admin' => $events,
            'organizer' => $events->where('events.organizer_id', $actor['id']),
            'officer' => $events->join('event_officers', 'event_officers.event_id = events.id')
                ->where('event_officers.officer_id', $actor['id']),
            default => $events->where('1 = 0', null, false),
        };
    }

    public function customerBookings(array $actor)
    {
        return $this->db->table('bookings')->where('bookings.user_id', $actor['id']);
    }

    public function collect(array $actor): array
    {
        $role = $actor['role_name'];
        if ($role === 'customer') {
            $bookings = $this->customerBookings($actor)->countAllResults();
            $tickets = (new TicketRead($actor))->customerSummary();
            $pending = $this->customerBookings($actor)->join('payments','payments.booking_id=bookings.id')
                ->where('payments.payment_status','pending')->countAllResults();
            $upcoming = $this->db->table('bookings b')->select('e.slug,e.event_name,e.event_date,e.start_time,e.venue')->distinct()
                ->join('events e', 'e.id=b.event_id')->join('payments p', 'p.settled_booking_id=b.id AND ' . TicketIssuance::SETTLED, 'inner', false)
                ->where('b.user_id', $actor['id'])->where('TIMESTAMP(e.event_date,e.start_time) >=', (new BookingLedger())->stamp())
                ->orderBy('e.event_date')->orderBy('e.start_time')->get(5)->getResultArray();

            return ['metrics' => ['Pemesanan Saya'=>$bookings, 'E-Ticket Saya'=>$tickets['total']],
                'customerMetrics'=>['Pembayaran Tertunda'=>$pending,'E-Ticket Aktif'=>$tickets['active'],
                    'E-Ticket Terpakai'=>$tickets['used']], 'upcomingBooked'=>$upcoming]
                + $this->transactions($actor);
        }
        $scope = $this->eventsFor($actor)->select('events.id')->getCompiledSelect();
        $all = $this->eventsFor($actor)->countAllResults();
        $published = $this->eventsFor($actor)->where('events.status', 'published')->countAllResults();
        if ($role === 'officer') {
            $upcoming = $this->eventsFor($actor)->groupStart()->where('events.event_date >', date('Y-m-d'))
                ->orGroupStart()->where('events.event_date', date('Y-m-d'))->where('events.end_time >', date('H:i:s'))
                ->groupEnd()->groupEnd()->countAllResults();
            $checks = $this->db->table('check_ins')->where("event_id IN ($scope)", null, false)->countAllResults();
            $metrics = ['Event Ditugaskan' => $all, 'Event Mendatang' => $upcoming, 'Check-In Berhasil' => $checks];
        } else {
            $stock = $this->db->table('ticket_categories')
                ->select('COALESCE(SUM(quota), 0) quota, COALESCE(SUM(reserved_qty),0) reserved, COALESCE(SUM(sold_qty),0) sold', false)
                ->where("event_id IN ($scope)", null, false)->get()->getRowArray();
            $metrics = ['Total Event' => $all, 'Event Terbit' => $published, 'Kuota Tiket' => $stock['quota'], 'Tiket Terjual' => $stock['sold']];
            $metrics['Event Draf'] = $this->eventsFor($actor)->where('events.status', 'draft')->countAllResults();
            $metrics['Event Arsip'] = $all - $published - $metrics['Event Draf'];
            $metrics['Tiket Direservasi'] = $stock['reserved'];
            if ($role === 'admin') {
                $metrics = ['Total Pengguna' => $this->db->table('users')->countAllResults(),
                    'Pengguna Aktif' => $this->db->table('users')->where('status', 'active')->countAllResults()] + $metrics;
                $metrics += ['Total Pemesanan' => $this->db->table('bookings')->countAllResults(),
                    'Check-In Berhasil' => $this->db->table('check_ins')->countAllResults()];
            } else {
                $metrics['Tiket Tersedia'] = $stock['quota'] - $stock['reserved'] - $stock['sold'];
            }
        }
        $availability = $this->db->table('ticket_categories')->select('event_id')
            ->select('SUM(quota - reserved_qty - sold_qty) AS available', false)->groupBy('event_id')->getCompiledSelect();
        $events = $this->eventsFor($actor)->select('events.id, events.event_name, events.event_date, events.start_time, events.venue, events.status, stock.available')
            ->join("($availability) AS stock", 'stock.event_id = events.id', 'left', false);
        if ($role === 'admin') {
            return [
                'metrics' => $metrics, 'events' => $events->orderBy('events.created_at', 'DESC')->orderBy('events.id', 'DESC')->get(8)->getResultArray(),
                'recent' => (new Accounts())->query()->orderBy('users.id', 'DESC')->get(6)->getResultArray(),
                'distribution' => $this->db->table('roles')->select('role_name')->selectCount('users.id', 'total')
                    ->join('users', 'users.role_id = roles.id', 'left')->groupBy('roles.id, roles.role_name')->get()->getResultArray(),
                'audit' => $this->db->table('activity_logs')->select('activity, created_at')->orderBy('id', 'DESC')->get(6)->getResultArray(),
            ] + $this->transactions($actor);
        }

        return ['metrics' => $metrics, 'events' => $events->orderBy('events.event_date')->orderBy('events.start_time')->get()->getResultArray()]
            + ($role === 'organizer' ? $this->transactions($actor) : []);
    }

    private function transactions(array $actor): array
    {
        $scope = new TransactionRead($actor);
        $counts = $scope->scope()->select('bookings.status')->selectCount('bookings.id','total')->groupBy('bookings.status')->get()->getResultArray();
        $counts = array_column($counts, 'total', 'status');
        $metrics = ['Menunggu Pembayaran' => $counts['pending'] ?? 0, 'Pemesanan Lunas' => $counts['paid'] ?? 0];
        if ($actor['role_name'] !== 'customer') {
            $metrics += ['Total Pemesanan' => array_sum($counts), 'Kedaluwarsa' => $counts['expired'] ?? 0, 'Dibatalkan' => $counts['cancelled'] ?? 0];
            if ($actor['role_name'] === 'admin') {
                $metrics['Percobaan Pembayaran'] = $this->db->table('payments')->countAllResults();
                $metrics['Perlu Rekonsiliasi'] = $this->db->table('payments')->where('reconciliation_reason IS NOT NULL', null, false)->countAllResults();
            }
        }
        $bookings = $scope->scope()->select('bookings.booking_code, bookings.status, bookings.total_amount, events.event_name')
            ->select("(bookings.status = 'pending' AND bookings.request_key IS NOT NULL AND bookings.close_intent IS NULL AND bookings.expired_at > "
                . $this->db->escape((new BookingLedger())->stamp()) . ') AS can_pay', false)
            ->orderBy('bookings.id', 'DESC')->get(5)->getResultArray();

        return ['bookingMetrics'=>$metrics,'recentBookings'=>$bookings];
    }
}
