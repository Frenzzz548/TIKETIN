<?php

namespace App\Commands;

use App\Services\TicketIssuance;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

final class IssueTickets extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:issue-tickets';
    protected $description = 'Terbitkan kembali tiket yang belum tercatat untuk booking lunas.';
    protected $usage = 'tiketin:issue-tickets [booking-code]';

    public function run(array $params)
    {
        $code = $params[0] ?? null;
        if ($code !== null && !preg_match('/\A[A-Z0-9-]{1,40}\z/D', $code)) {
            CLI::error('Format kode booking tidak valid.');
            return EXIT_ERROR;
        }

        $query = db_connect()->table('bookings b')->select('b.id')->distinct()->join('payments p', 'p.booking_id=b.id')
            ->join('booking_items i', 'i.booking_id=b.id')->join('booking_attendees a', 'a.booking_item_id=i.id')
            ->join('e_tickets t', 't.booking_attendee_id=a.id', 'left')->where(TicketIssuance::SETTLED, null, false)
            ->where('t.id', null)->orderBy('b.id');
        if ($code !== null) {
            $query->where('b.booking_code', $code);
        }
        $bookings = $query->get(50)->getResultArray();
        $issuance = new TicketIssuance();
        $issued = $failures = 0;
        foreach ($bookings as $booking) {
            try {
                $issued += $issuance->recover((int) $booking['id']);
            } catch (Throwable) {
                $failures++;
                CLI::error('Penerbitan gagal untuk booking ID ' . (int) $booking['id'] . '.');
            }
        }
        CLI::write('Pemesanan diperiksa ' . count($bookings) . ' · tiket diterbitkan ' . $issued . ' · gagal ' . $failures);

        return $failures ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
