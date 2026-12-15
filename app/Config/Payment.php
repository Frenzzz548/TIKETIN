<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use DomainException;

final class Payment extends BaseConfig
{
    public string $provider = 'simulation';
    public bool $simulationEnabled = true;
    public bool $publicDemoEnabled = false;
    public string $midtransEnvironment = 'sandbox';
    public string $serverKey = '';
    public string $clientKey = '';

    public function simulationAvailable(): bool
    {
        return $this->simulationEnabled
            && (in_array(ENVIRONMENT, ['development', 'testing'], true)
                || (ENVIRONMENT === 'production' && $this->publicDemoEnabled));
    }

    public function sandboxAvailable(): bool
    {
        return in_array(ENVIRONMENT, ['development', 'testing'], true) && $this->midtransEnvironment === 'sandbox'
            && preg_match('/\ASB-Mid-server-[a-zA-Z0-9_-]+\z/D', $this->serverKey) === 1
            && preg_match('/\ASB-Mid-client-[a-zA-Z0-9_-]+\z/D', $this->clientKey) === 1;
    }

    public function mode(): string
    {
        if (($this->provider === 'simulation' && $this->simulationAvailable())
            || ($this->provider === 'midtrans' && $this->sandboxAvailable())) {
            return $this->provider;
        }

        throw new DomainException('Metode pembayaran yang dikonfigurasi sedang tidak tersedia.');
    }
}
