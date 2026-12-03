<?php

namespace App\Commands;

use App\Services\PaymentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ReconcilePayments extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:reconcile-payments';
    protected $description = 'Periksa status otoritatif percobaan Midtrans Sandbox.';
    protected $usage = 'tiketin:reconcile-payments [payment-id] [--limit 10]';

    public function run(array $params)
    {
        $target = $params[0] ?? null;
        if ($target !== null && !ctype_digit((string) $target)) {
            CLI::error('ID pembayaran harus berupa angka.');
            return EXIT_ERROR;
        }
        $db = db_connect();
        $query = $db->table('payments')->where('provider','midtrans');
        if ($target !== null) {
            $query->where('id', (int) $target);
        } else {
            $query->groupStart()->where('payment_status','pending')->orWhere('reconciliation_reason IS NOT NULL', null, false)->groupEnd();
        }
        $rows = $query->orderBy('reconciled_at')->orderBy('id')->get(max(1, min(25, (int) ($params['limit'] ?? 10))))->getResultArray();
        $success = 0;
        foreach ($rows as $row) {
            try {
                $result = (new PaymentService())->refresh($row);
                $success += (int) ($result !== 'unavailable');
            } catch (\Throwable) {
                CLI::error('Status tidak dapat diperiksa untuk pembayaran ID ' . (int) $row['id'] . '.');
            }
        }
        CLI::write('Diperiksa ' . count($rows) . ' · respons status ' . $success . ' · perlu dicoba lagi ' . (count($rows) - $success));

        return count($rows) === $success ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
