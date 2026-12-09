<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DomainException;

final class PaymentConfigStatus extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:payment-config';
    protected $description = 'Periksa penyedia pembayaran tanpa menampilkan kredensial.';

    public function run(array $params)
    {
        $config = config('Payment');
        CLI::write('Simulasi ' . ($config->simulationAvailable() ? 'aktif' : 'nonaktif'));
        CLI::write('Midtrans Sandbox ' . ($config->sandboxAvailable() ? 'terkonfigurasi' : 'belum terkonfigurasi'));
        try {
            CLI::write('Penyedia default ' . $config->mode());
            return EXIT_SUCCESS;
        } catch (DomainException) {
            CLI::error('Penyedia default tidak dapat digunakan.');
            return EXIT_ERROR;
        }
    }
}
