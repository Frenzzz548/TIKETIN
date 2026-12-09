<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;
use Throwable;

final class Reporting
{
    public const TYPES = [
        'sales' => ['Penjualan Tiket', 'Tanggal settlement', [
            'event_name'=>'Event', 'ticket_name'=>'Kategori tiket', 'units'=>'Unit terjual', 'amount'=>'Nilai tiket'], ['units','amount']],
        'revenue' => ['Nilai Settlement', 'Tanggal settlement', [
            'event_name'=>'Event', 'provider'=>'Penyedia', 'bookings'=>'Booking lunas', 'amount'=>'Nilai settlement'], ['bookings','amount']],
        'bookings' => ['Status Pemesanan', 'Tanggal pemesanan', [
            'event_name'=>'Event', 'provider'=>'Penyedia booking', 'status'=>'Status booking', 'bookings'=>'Pemesanan', 'paid'=>'Settlement sah'], ['bookings','paid']],
        'payments' => ['Status Pembayaran', 'Tanggal percobaan', [
            'event_name'=>'Event', 'provider'=>'Penyedia', 'status'=>'Status pembayaran', 'attempts'=>'Percobaan',
            'paid'=>'Settlement sah', 'amount'=>'Nilai settlement'], ['attempts','paid','amount']],
        'events' => ['Kinerja Event', 'Tanggal pemesanan', [
            'event_name'=>'Event', 'event_date'=>'Jadwal event', 'bookings'=>'Pemesanan', 'paid'=>'Settlement sah',
            'units'=>'Unit terjual', 'amount'=>'Nilai settlement'], ['bookings','paid','units','amount']],
        'attendance' => ['Kehadiran', 'Tanggal tiket terbit', [
            'event_name'=>'Event', 'ticket_name'=>'Kategori tiket', 'issued'=>'Tiket terbit', 'eligible'=>'Peserta tercakup',
            'checked'=>'Check-in', 'remaining'=>'Tersisa', 'rate'=>'Kehadiran'], ['issued','eligible','checked','remaining']],
        'participants' => ['Daftar Peserta', 'Tanggal tiket terbit', [
            'event_name'=>'Event', 'ticket_name'=>'Kategori tiket', 'attendee_name'=>'Peserta', 'checkin_time'=>'Check-in WIB',
            'issued'=>'Tiket terbit'], ['issued']],
    ];
    public const CSV_LIMIT = 500;
    public const PDF_LIMIT = 150;

    private readonly BaseConnection $db;

    public function __construct(private readonly array $actor)
    {
        if (!in_array($actor['role_name'], ['admin', 'organizer'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->db = db_connect();
    }

    public static function statuses(string $type): array
    {
        return match ($type) {
            'bookings', 'events' => TransactionRead::BOOKING_STATES,
            'payments' => TransactionRead::PAYMENT_STATES,
            default => [],
        };
    }

    public static function usesTicket(string $type): bool
    {
        return in_array($type, ['sales','attendance','participants'], true);
    }

    public function events(): BaseBuilder
    {
        return (new PortalData())->eventsFor($this->actor);
    }

    public function options(): array
    {
        $events = $this->events()->select('events.id,events.event_name')->orderBy('event_name')->get()->getResultArray();
        $ids = $this->events()->select('events.id')->getCompiledSelect();
        $tickets = $this->db->table('ticket_categories tc')->select('tc.id, tc.event_id, tc.ticket_name, events.event_name')
            ->join('events', 'events.id=tc.event_id')->where("tc.event_id IN ($ids)", null, false)
            ->orderBy('events.event_name')->orderBy('tc.ticket_name')->get()->getResultArray();
        $categories = $this->db->table('event_categories')->select('id,category_name')->orderBy('category_name')->get()->getResultArray();

        return compact('events','tickets','categories');
    }

    public function validate(string $type, ReportPeriod $period): void
    {
        if (!isset(self::TYPES[$type])) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($period->event && !$this->events()->where('events.id', $period->event)->countAllResults()) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($period->category && !$this->db->table('event_categories')->where('id', $period->category)->countAllResults()) {
            throw new DomainException('Kategori event tidak ditemukan.');
        }
        if ($period->ticket) {
            $ticket = $this->events()->join('ticket_categories tc', 'tc.event_id=events.id')
                ->where('tc.id', $period->ticket);
            if ($period->event) {
                $ticket->where('events.id', $period->event);
            }
            if (!self::usesTicket($type) || !$ticket->countAllResults()) {
                throw PageNotFoundException::forPageNotFound();
            }
        }
        if (($period->provider !== '' && !isset(TransactionRead::PROVIDERS[$period->provider]))
            || ($period->status !== '' && !isset(self::statuses($type)[$period->status]))) {
            throw new DomainException('Pilihan penyedia atau status tidak valid untuk laporan ini.');
        }
    }

    public function result(string $type, ReportPeriod $period, int $page = 1, ?string $export = null): array
    {
        $this->validate($type, $period);
        $this->db->transBegin();
        try {
            $sql = $this->query($type, $period)->getCompiledSelect();
            $fields = self::TYPES[$type][3];
            $totals = $this->db->table("($sql) AS report_rows")->selectCount('*', 'row_count');
            foreach ($fields as $field) {
                $totals->select("COALESCE(SUM($field),0) AS $field", false);
            }
            $totals = $totals->get()->getRowArray();
            $page = max(1, min($page, (int) ceil((int) $totals['row_count'] / 12)));
            $limit = match ($export) { 'pdf' => self::PDF_LIMIT, 'csv' => self::CSV_LIMIT, default => 12 };
            if ($export && (int) $totals['row_count'] > $limit) {
                throw new DomainException("Laporan melebihi batas $limit baris. Persempit filter sebelum mengunduh.");
            }
            $order = self::usesTicket($type) ? 'ticket_name' : 'event_name';
            $rows = $this->db->table("($sql) AS report_rows");
            if ($type === 'events') {
                $rows->orderBy('units', 'DESC');
            }
            $rows->orderBy('event_name')->orderBy('event_id')->orderBy($order);
            foreach (['provider','status','participant_id'] as $column) {
                if (isset(self::TYPES[$type][2][$column]) || ($column === 'participant_id' && $type === 'participants')) {
                    $rows->orderBy($column);
                }
            }
            $rows = $rows->get($limit, $export ? 0 : ($page - 1) * 12)->getResultArray();
            $this->db->transCommit();

            return ['totals'=>$totals,'rows'=>$rows,'page'=>$page,'total'=>(int)$totals['row_count']];
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    private function scope(BaseBuilder $query, ReportPeriod $period): BaseBuilder
    {
        $query->where('e.deleted_at', null);
        if ($this->actor['role_name'] === 'organizer') {
            $query->where('e.organizer_id', $this->actor['id']);
        }
        if ($period->event) {
            $query->where('e.id', $period->event);
        }
        if ($period->category) {
            $query->where('e.category_id', $period->category);
        }

        return $query;
    }

    private function dates(BaseBuilder $query, string $column, ReportPeriod $period): BaseBuilder
    {
        return $query->where("$column >=", $period->from . ' 00:00:00')->where("$column <", $period->until . ' 00:00:00');
    }

    private function bookingBase(ReportPeriod $period): BaseBuilder
    {
        return $this->scope($this->db->table('bookings b')->join('events e', 'e.id=b.event_id')
            ->join('payments p', 'p.settled_booking_id=b.id AND ' . TicketIssuance::SETTLED, 'left', false), $period);
    }

    private function query(string $type, ReportPeriod $period): BaseBuilder
    {
        $query = $this->bookingBase($period);
        if ($type !== 'events') {
            $query->select('e.id AS event_id');
        }
        if ($type === 'attendance' || $type === 'participants') {
            return $this->attendance($query, $period, $type);
        }
        if ($type === 'events') {
            return $this->performance($query, $period);
        }
        if ($type === 'payments') {
            $query->join('payments a', 'a.booking_id=b.id')
                ->select('e.event_name,a.provider,a.payment_status AS status,COUNT(*) AS attempts,
                    COUNT(CASE WHEN a.id=p.id THEN 1 END) AS paid,
                    SUM(CASE WHEN a.id=p.id THEN a.amount ELSE 0 END) AS amount', false)
                ->groupBy(['e.id','e.event_name','a.provider','a.payment_status']);
            if ($period->status !== '') {
                $query->where('a.payment_status', $period->status);
            }
            if ($period->provider !== '') {
                $query->where('a.provider', $period->provider);
            }

            return $this->dates($query, 'a.created_at', $period);
        }
        if ($period->provider !== '') {
            $query->where('b.payment_provider', $period->provider);
        }
        if ($type === 'bookings') {
            $query->select('e.event_name,b.payment_provider AS provider,b.status,COUNT(*) AS bookings,COUNT(p.id) AS paid', false)
                ->groupBy(['e.id','e.event_name','b.payment_provider','b.status']);
            if ($period->status !== '') {
                $query->where('b.status', $period->status);
            }

            return $this->dates($query, 'b.booking_date', $period);
        }
        $this->dates($query, 'p.paid_at', $period);
        if ($type === 'revenue') {
            return $query->select('e.event_name,p.provider,COUNT(*) AS bookings,SUM(p.amount) AS amount', false)
                ->groupBy(['e.id','e.event_name','p.provider']);
        }
        $query->join('booking_items i', 'i.booking_id=b.id')->join('ticket_categories tc', 'tc.id=i.ticket_category_id');
        if ($period->ticket) {
            $query->where('tc.id', $period->ticket);
        }

        return $query->select('e.event_name,tc.ticket_name,SUM(i.quantity) AS units,SUM(i.subtotal) AS amount', false)
            ->groupBy(['e.id','e.event_name','tc.id','tc.ticket_name']);
    }

    private function performance(BaseBuilder $query, ReportPeriod $period): BaseBuilder
    {
        $this->dates($query, 'b.booking_date', $period);
        if ($period->provider !== '') {
            $query->where('b.payment_provider', $period->provider);
        }
        if ($period->status !== '') {
            $query->where('b.status', $period->status);
        }
        $activity = $query->select('e.id,COUNT(*) AS bookings,COUNT(p.id) AS paid,COALESCE(SUM(p.amount),0) AS amount,
            SUM(CASE WHEN p.id IS NOT NULL THEN (SELECT COALESCE(SUM(i.quantity),0) FROM booking_items i WHERE i.booking_id=b.id)
            ELSE 0 END) AS units', false)->groupBy('e.id')->getCompiledSelect();

        return $this->scope($this->db->table('events e'), $period)->join("($activity) s", 's.id=e.id', 'left', false)
            ->select('e.id AS event_id,e.event_name,e.event_date,COALESCE(s.bookings,0) AS bookings, COALESCE(s.paid,0) AS paid,
                COALESCE(s.units,0) AS units,COALESCE(s.amount,0.00) AS amount', false);
    }

    private function attendance(BaseBuilder $query, ReportPeriod $period, string $type): BaseBuilder
    {
        $query->join('booking_items i', 'i.booking_id=b.id')->join('ticket_categories tc', 'tc.id=i.ticket_category_id')
            ->join('booking_attendees ba', 'ba.booking_item_id=i.id')->join('e_tickets t', 't.booking_attendee_id=ba.id')
            ->join('check_ins c', 'c.e_ticket_id=t.id', 'left');
        $this->dates($query, 't.issued_at', $period);
        if ($period->ticket) {
            $query->where('tc.id', $period->ticket);
        }
        if ($period->provider !== '') {
            $query->where('b.payment_provider', $period->provider);
        }
        if ($type === 'participants') {
            return $query->select('e.event_name,tc.ticket_name,ba.id AS participant_id,ba.attendee_name,c.checkin_time,1 AS issued', false);
        }
        $query->select("e.event_name,tc.ticket_name,COUNT(*) AS issued,COUNT(c.id) AS checked,
            SUM(CASE WHEN p.id IS NOT NULL AND t.status='valid' AND c.id IS NULL THEN 1 ELSE 0 END) AS remaining,
            COUNT(c.id)+SUM(CASE WHEN p.id IS NOT NULL AND t.status='valid' AND c.id IS NULL THEN 1 ELSE 0 END) AS eligible", false);

        return $query->groupBy(['e.id','e.event_name','tc.id','tc.ticket_name']);
    }

    public function dashboard(ReportPeriod $period): array
    {
        $this->validate('events', $period);
        $events = $this->result('events', $period);
        $attendance = $this->result('attendance', $period)['totals'];
        $sales = $this->result('sales', $period);
        $revenue = $this->query('revenue', $period)->getCompiledSelect();
        $byProvider = $this->db->table("($revenue) r")->select('provider, SUM(amount) AS amount, SUM(SUM(amount)) OVER () AS total', false)
            ->groupBy('provider')->get()->getResultArray();
        $providers = array_column($byProvider, 'amount', 'provider');
        $totalValue = $byProvider[0]['total'] ?? '0.00';
        $pending = $this->bookingBase($period)->join('payments a', 'a.booking_id=b.id')->where('a.payment_status','pending');
        $this->dates($pending, 'a.created_at', $period);
        if ($period->provider !== '') {
            $pending->where('a.provider', $period->provider);
        }
        $pending = $pending->countAllResults();
        $settled = $this->bookingBase($period);
        $booked = $this->bookingBase($period);
        if ($period->provider !== '') {
            $settled->where('b.payment_provider', $period->provider);
            $booked->where('b.payment_provider', $period->provider);
        }
        $trendBookings = $this->dates($booked, 'b.booking_date', $period)->select('DATE(b.booking_date) AS day, COUNT(*) AS bookings', false)
            ->groupBy('day')->orderBy('day')->get()->getResultArray();
        $trendSettlement = $this->dates($settled, 'p.paid_at', $period)
            ->select('DATE(p.paid_at) AS day, SUM(p.amount) AS amount', false)->groupBy('day')->orderBy('day')->get()->getResultArray();
        $stock = $this->scope($this->db->table('events e')->join('ticket_categories tc','tc.event_id=e.id','left'), $period)
            ->select('COALESCE(SUM(tc.quota),0) AS capacity, COALESCE(SUM(tc.reserved_qty),0) AS reserved,
                COALESCE(SUM(tc.quota-tc.sold_qty-tc.reserved_qty),0) AS available', false)->get()->getRowArray();

        return compact('events','attendance','sales','providers','totalValue','pending','trendBookings','trendSettlement','stock');
    }

    public static function percent(int $part, int $whole): string
    {
        return number_format($whole > 0 ? round(100 * $part / $whole, 1) : 0, 1, ',', '.') . '%';
    }
}
