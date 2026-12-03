<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;

final class TicketAvailability
{
    public const LABELS = [
        'on_sale' => 'Tersedia', 'upcoming' => 'Penjualan Belum Dibuka',
        'sold_out' => 'Habis', 'ended' => 'Penjualan Berakhir', 'inactive' => 'Nonaktif',
    ];

    public static function stateSql(BaseConnection $db, DateTimeImmutable $now): string
    {
        $instant = $db->escape($now->format('Y-m-d H:i:s'));

        return "CASE
            WHEN ticket_categories.status <> 'active' OR events.status <> 'published' THEN 'inactive'
            WHEN TIMESTAMP(events.event_date, events.start_time) <= $instant OR ticket_categories.sale_end <= $instant THEN 'ended'
            WHEN ticket_categories.quota <= ticket_categories.reserved_qty + ticket_categories.sold_qty THEN 'sold_out'
            WHEN ticket_categories.sale_start > $instant THEN 'upcoming'
            ELSE 'on_sale' END";
    }

    public static function tickets(BaseConnection $db, DateTimeImmutable $now)
    {
        $state = self::stateSql($db, $now);

        return $db->table('ticket_categories')->join('events', 'events.id = ticket_categories.event_id')
            ->select("ticket_categories.*, ($state) AS availability, ticket_categories.quota - ticket_categories.reserved_qty - ticket_categories.sold_qty AS remaining", false);
    }

    public static function price(string $price): string
    {
        return (float) $price === 0.0 ? 'Gratis'
            : 'Rp ' . number_format((float) $price, str_ends_with($price, '.00') ? 0 : 2, ',', '.');
    }
}
