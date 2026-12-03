<?php

namespace App\Services;

use CodeIgniter\Exceptions\PageNotFoundException;

final class TransactionRead
{
    public const BOOKING_STATES = ['pending'=>'Menunggu pembayaran','paid'=>'Lunas','expired'=>'Kedaluwarsa','cancelled'=>'Dibatalkan','refunded'=>'Dana dikembalikan'];
    public const PAYMENT_STATES = ['pending'=>'Menunggu','paid'=>'Terverifikasi','failed'=>'Gagal atau ditutup','expired'=>'Kedaluwarsa','refunded'=>'Dana dikembalikan'];
    public const PROVIDERS = ['simulation'=>'Simulasi lokal','midtrans'=>'Midtrans Sandbox','free'=>'Penyelesaian gratis','legacy'=>'Data sebelumnya'];
    public const METHODS = ['va'=>'Virtual Account','qris'=>'QRIS','ewallet'=>'E-Wallet','internal'=>'Internal'];

    public function __construct(private readonly array $actor)
    {
    }

    public function scope()
    {
        $query = db_connect()->table('bookings')->join('events', 'events.id = bookings.event_id');

        return match ($this->actor['role_name']) {
            'admin' => $query,
            'organizer' => $query->where('events.organizer_id', $this->actor['id']),
            'customer' => $query->where('bookings.user_id', $this->actor['id']),
            default => $query->where('1 = 0', null, false),
        };
    }

    public function one(string $code): array
    {
        return $this->scope()->select('bookings.*, events.event_name, events.poster, events.poster_alt, events.slug, events.venue, events.event_date, events.start_time')
            ->where('bookings.booking_code', $code)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
    }

    public function payment(int $id): array
    {
        return $this->scope()->join('payments', 'payments.booking_id = bookings.id')->where('payments.id', $id)
            ->select('payments.*, bookings.booking_code, events.event_name')->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
    }

    public function history(array $filter, bool $payments): array
    {
        $db = db_connect();
        $query = $this->scope()->join('users', 'users.id = bookings.user_id');
        if ($payments) {
            $query->join('payments', 'payments.booking_id = bookings.id');
        }
        if ($filter['q'] !== '') {
            $query->groupStart()->like('bookings.booking_code', $filter['q'])->orLike('events.event_name', $filter['q']);
            if ($payments) {
                $query->orLike('payments.payment_reference', $filter['q']);
            }
            if ($this->actor['role_name'] === 'admin') {
                $query->orLike('users.name', $filter['q'])->orLike('users.email', $filter['q']);
            }
            $query->groupEnd();
        }
        $statuses = $payments ? self::PAYMENT_STATES : self::BOOKING_STATES;
        if (isset($statuses[$filter['status']])) {
            $query->where($payments ? 'payments.payment_status' : 'bookings.status', $filter['status']);
        }
        if (isset(self::PROVIDERS[$filter['provider']])) {
            $query->where($payments ? 'payments.provider' : 'bookings.payment_provider', $filter['provider']);
        }
        if (ctype_digit($filter['event'])) {
            $query->where('bookings.event_id', $filter['event']);
        }
        if (preg_match('/\A(\d{4})-(\d\d)-(\d\d)\z/D', $filter['date'], $date)
            && checkdate((int)$date[2], (int)$date[3], (int)$date[1])) {
            $column = $payments ? 'payments.created_at' : 'bookings.booking_date';
            $query->where("$column >=", $filter['date'] . ' 00:00:00')->where("$column <=", $filter['date'] . ' 23:59:59');
        }
        $total = $query->countAllResults(false);
        $page = max(1, min((int) $filter['page'], (int) ceil($total / 12)));
        $query->select('bookings.booking_code, bookings.status, bookings.total_amount, bookings.booking_date, bookings.expired_at, bookings.payment_provider, events.event_name, events.poster, events.poster_alt');
        if ($this->actor['role_name'] === 'admin') {
            $query->select('users.name AS customer_name');
        }
        if ($payments) {
            $query->select('payments.id, payments.payment_reference, payments.provider, payments.payment_method, payments.amount, payments.provider_state, payments.reconciliation_reason, payments.payment_status, payments.created_at, payments.paid_at')
                ->orderBy('payments.id', 'DESC');
        } else {
            $units = $db->table('booking_items')->select('booking_id')->selectSum('quantity', 'units')->groupBy('booking_id')->getCompiledSelect();
            $latest = $db->table('payments')->select('booking_id')->selectMax('id', 'latest_id')->groupBy('booking_id')->getCompiledSelect();
            $query->join("($units) AS quantities", 'quantities.booking_id=bookings.id', 'left', false)
                ->join("($latest) AS latest", 'latest.booking_id=bookings.id', 'left', false)
                ->join('payments', 'payments.id=latest.latest_id', 'left')->select('quantities.units, payments.payment_status')
                ->orderBy('bookings.id', 'DESC');
        }

        return ['rows' => $query->get(12, ($page - 1)*12)->getResultArray(), 'page' => $page, 'total' => $total];
    }

    public function attempts(int $bookingId): array
    {
        return db_connect()->table('payments')->where('booking_id', $bookingId)->orderBy('id','DESC')->get()->getResultArray();
    }

    public function participants(int $bookingId): array
    {
        $query = db_connect()->table('booking_attendees')
            ->join('booking_items', 'booking_items.id = booking_attendees.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('booking_items.booking_id', $bookingId)
            ->select('booking_attendees.attendee_name, booking_attendees.unit_number, ticket_categories.ticket_name');
        if ($this->actor['role_name'] === 'customer') {
            $query->select('booking_attendees.attendee_email');
        }

        return $query->orderBy('booking_attendees.booking_item_id')->orderBy('booking_attendees.unit_number')->get()->getResultArray();
    }
}
