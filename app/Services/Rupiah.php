<?php

namespace App\Services;

use DomainException;

final class Rupiah
{
    public const MAX = 99999999999999;

    public static function cents(string $amount): int
    {
        if (!preg_match('/\A(\d{1,12})(?:\.(\d{1,2}))?\z/D', $amount, $parts)) {
            throw new DomainException('Nominal pembayaran tidak valid.');
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function decimal(int $cents): string
    {
        if ($cents < 0 || $cents > self::MAX) {
            throw new DomainException('Total pemesanan di luar batas nominal.');
        }

        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function label(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');
        $fraction = str_pad($fraction, 2, '0');
        $grouped = strrev(implode('.', str_split(strrev($whole), 3)));

        return 'Rp ' . $grouped . ($fraction === '00' ? '' : ',' . $fraction);
    }
}
