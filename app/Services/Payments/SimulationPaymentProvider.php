<?php

namespace App\Services\Payments;

use Config\Payment;
use DomainException;

final class SimulationPaymentProvider
{
    public const METHODS = ['va' => 'Virtual Account', 'qris' => 'QRIS', 'ewallet' => 'E-Wallet'];

    public function __construct(private readonly Payment $config)
    {
    }

    public function assertEnabled(): void
    {
        if (!$this->config->simulationAvailable()) {
            throw new DomainException('Simulasi pembayaran tidak tersedia.');
        }
    }

    public function outcome(array $payment, bool $success): array
    {
        $this->assertEnabled();
        if ($payment['provider'] !== 'simulation') {
            throw new DomainException('Percobaan pembayaran ini tidak dapat disimulasikan.');
        }

        return ['state' => $success ? 'settlement' : 'failure', 'amount' => $payment['amount']];
    }
}
