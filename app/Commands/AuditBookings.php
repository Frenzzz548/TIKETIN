<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class AuditBookings extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:audit-bookings';
    protected $description = 'Periksa integritas booking dan inventory dalam satu snapshot baca.';

    public function run(array $params)
    {
        $db = db_connect();
        $queries = [
            'inventory_invalid' => 'SELECT COUNT(*) FROM ticket_categories WHERE reserved_qty < 0 OR sold_qty < 0 OR reserved_qty + sold_qty > quota',
            'reservation_mismatch' => "SELECT COUNT(*) FROM ticket_categories t LEFT JOIN (
                SELECT i.ticket_category_id, SUM(i.quantity) units FROM booking_items i JOIN bookings b ON b.id=i.booking_id
                WHERE b.status='pending' GROUP BY i.ticket_category_id
                ) x ON x.ticket_category_id=t.id WHERE t.reserved_qty <> COALESCE(x.units,0)",
            'sold_mismatch' => "SELECT COUNT(*) FROM ticket_categories t LEFT JOIN (
                SELECT i.ticket_category_id, SUM(i.quantity) units FROM booking_items i JOIN bookings b ON b.id=i.booking_id
                WHERE b.status IN ('paid','refunded') GROUP BY i.ticket_category_id
                ) x ON x.ticket_category_id=t.id WHERE t.sold_qty <> COALESCE(x.units,0)",
            'orphan_items_or_event_mismatch' => 'SELECT COUNT(*) FROM booking_items i LEFT JOIN bookings b ON b.id=i.booking_id
                LEFT JOIN ticket_categories t ON t.id=i.ticket_category_id
                WHERE b.id IS NULL OR t.id IS NULL OR i.event_id<>b.event_id OR i.event_id<>t.event_id',
            'orphan_participants' => 'SELECT COUNT(*) FROM booking_attendees a LEFT JOIN booking_items i ON i.id=a.booking_item_id WHERE i.id IS NULL OR i.event_id<>a.event_id',
            'participant_mismatch' => 'SELECT COUNT(*) FROM booking_items i LEFT JOIN (
                SELECT booking_item_id, COUNT(*) units, MIN(unit_number) first_unit, MAX(unit_number) last_unit FROM booking_attendees GROUP BY booking_item_id
                ) a ON a.booking_item_id=i.id WHERE i.quantity<>COALESCE(a.units,0) OR a.first_unit<>1 OR a.last_unit<>i.quantity',
            'snapshot_mismatch' => 'SELECT COUNT(*) FROM bookings b LEFT JOIN (SELECT booking_id, SUM(subtotal) total FROM booking_items GROUP BY booking_id) i
                ON i.booking_id=b.id WHERE i.total IS NULL OR b.subtotal<>i.total OR b.total_amount<>i.total+b.admin_fee-b.discount',
            'settlement_mismatch' => "SELECT COUNT(*) FROM bookings b LEFT JOIN (SELECT booking_id, COUNT(*) total, MAX(amount) paid
                FROM payments WHERE payment_status IN ('paid','refunded') GROUP BY booking_id) p ON p.booking_id=b.id
                WHERE (b.status IN ('paid','refunded') AND (COALESCE(p.total,0)<>1 OR p.paid<>b.total_amount))
                   OR (b.status NOT IN ('paid','refunded') AND p.total IS NOT NULL)",
            'duplicate_references' => 'SELECT COUNT(*) FROM (SELECT payment_reference FROM payments GROUP BY payment_reference HAVING COUNT(*)>1) d',
            'stage4_etickets' => 'SELECT COUNT(*) FROM e_tickets t JOIN booking_attendees a ON a.id=t.booking_attendee_id JOIN booking_items i ON i.id=a.booking_item_id
                JOIN bookings b ON b.id=i.booking_id WHERE b.request_key IS NOT NULL',
            'stage4_checkins' => 'SELECT COUNT(*) FROM check_ins c JOIN e_tickets t ON t.id=c.e_ticket_id JOIN booking_attendees a ON a.id=t.booking_attendee_id
                JOIN booking_items i ON i.id=a.booking_item_id JOIN bookings b ON b.id=i.booking_id WHERE b.request_key IS NOT NULL',
        ];
        $db->query('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
        try {
            $anomalies = 0;
            foreach ($queries as $name => $sql) {
                $count = (int) array_values($db->query($sql)->getRowArray())[0];
                $anomalies += $count;
                CLI::write("$name $count");
            }
        } finally {
            $db->query('ROLLBACK');
        }
        return $anomalies ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
