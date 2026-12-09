<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class Tiketin extends BaseConfig
{
    public int $posterMaxBytes = 5242880;
    public string $name = 'TIKETIN';
    public string $currency = 'IDR';
    public int $bookingExpiryMinutes = 15;
    public int $checkInBeforeMinutes = 120;
}
