<?php

namespace App\Commands;

use App\Services\BookingLedger;
use App\Services\PaymentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ExpireBookings extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:expire-bookings';
    protected $description = 'Periksa pemesanan lewat batas waktu dan lepaskan reservasi yang aman.';
    protected $usage = 'tiketin:expire-bookings [--limit 10]';

    public function run(array $params)
    {
        $ledger = new BookingLedger();
        $service = new PaymentService($ledger);
        $limit = max(1, min(25, (int) ($params['limit'] ?? 10)));
        $rows = $ledger->db->table('bookings')->select('id')->where('status','pending')
            ->where('request_key IS NOT NULL', null, false)->where('expired_at <=',$ledger->stamp())
            ->orderBy('updated_at')->orderBy('id')->get($limit)->getResultArray();
        $counts = ['expired'=>0, 'pending'=>0, 'cancelled'=>0, 'paid'=>0, 'refunded'=>0, 'errors'=>0];
        foreach ($rows as $row) {
            try {
                $counts[$service->close((int) $row['id'], 'expired')]++;
            } catch (\Throwable) {
                $counts['errors']++;
                CLI::error('Pemeriksaan gagal untuk booking ID ' . (int) $row['id'] . '.');
            }
        }
        CLI::write('Diperiksa ' . count($rows) . ' · kedaluwarsa ' . $counts['expired'] . ' · tertahan ' . $counts['pending']
            . ' · dibayar/dibatalkan ' . ($counts['paid'] + $counts['cancelled']) . ' · error ' . $counts['errors']);

        return $counts['errors'] ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
