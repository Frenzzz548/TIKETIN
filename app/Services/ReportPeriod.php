<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class ReportPeriod
{
    public readonly string $from;
    public readonly string $to;
    public readonly string $until;
    public readonly ?int $event;
    public readonly ?int $category;
    public readonly ?int $ticket;
    public readonly string $provider;
    public readonly string $status;

    public function __construct(array $input, ?DateTimeImmutable $today = null)
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $today = ($today ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
        $start = self::date($input['from'] ?? $today->modify('-29 days')->format('Y-m-d'), $zone);
        $end = self::date($input['to'] ?? $today->format('Y-m-d'), $zone);
        if ($end < $start || $start->diff($end)->days > 365) {
            throw new DomainException('Rentang tanggal harus berurutan dan paling lama 366 hari.');
        }
        $this->from = $start->format('Y-m-d');
        $this->to = $end->format('Y-m-d');
        $this->until = $end->modify('+1 day')->format('Y-m-d');
        $this->event = self::id($input['event'] ?? '');
        $this->category = self::id($input['category'] ?? '');
        $this->ticket = self::id($input['ticket'] ?? '');
        $provider = $input['provider'] ?? '';
        $status = $input['status'] ?? '';
        if (!is_string($provider) || !is_string($status)) {
            throw new DomainException('Format penyedia atau status tidak valid.');
        }
        $this->provider = $provider;
        $this->status = $status;
    }

    private static function date(mixed $value, DateTimeZone $zone): DateTimeImmutable
    {
        $date = is_string($value) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/D', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone) : false;
        if (!$date || $date->format('Y-m-d') !== $value || $value < '2000-01-01' || $value > '2100-12-31') {
            throw new DomainException('Gunakan tanggal yang valid antara tahun 2000 dan 2100.');
        }

        return $date;
    }

    private static function id(mixed $value): ?int
    {
        if ($value === '') {
            return null;
        }
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,17}\z/D', $value)) {
            throw new DomainException('ID filter tidak valid.');
        }

        return (int) $value;
    }

    public function params(): array
    {
        return array_filter([
            'from' => $this->from, 'to' => $this->to, 'event' => $this->event,
            'category' => $this->category, 'ticket' => $this->ticket, 'provider' => $this->provider, 'status' => $this->status,
        ], static fn ($value) => $value !== '' && $value !== null);
    }
}
