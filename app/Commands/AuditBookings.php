<?php

namespace App\Commands;

use App\Services\TicketIssuance;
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
            'missing_issued_tickets' => 'SELECT COUNT(*) FROM booking_attendees a JOIN booking_items i ON i.id=a.booking_item_id
                JOIN bookings b ON b.id=i.booking_id JOIN payments p ON p.booking_id=b.id
                LEFT JOIN e_tickets t ON t.booking_attendee_id=a.id WHERE t.id IS NULL AND ' . TicketIssuance::SETTLED,
            'ticket_origin_mismatch' => "SELECT COUNT(*) FROM e_tickets t JOIN booking_attendees a ON a.id=t.booking_attendee_id
                JOIN booking_items i ON i.id=a.booking_item_id JOIN bookings b ON b.id=i.booking_id
                WHERE t.event_id<>b.event_id OR NOT EXISTS (SELECT 1 FROM payments p WHERE p.booking_id=b.id
                    AND b.status IN ('paid','refunded') AND p.payment_status IN ('paid','refunded') AND p.paid_at IS NOT NULL
                    AND p.provider=b.payment_provider AND p.amount=b.total_amount)",
            'qr_digest_mismatch' => "SELECT COUNT(*) FROM e_tickets WHERE BINARY ticket_code NOT REGEXP '^ET-[A-F0-9]{32}$'
                OR BINARY qr_token<>BINARY SHA2(CONCAT('TIKETIN:1:',SHA2(CONCAT('tiketin/admission/v1/',ticket_code),256)),256)",
            'checkin_state_mismatch' => "SELECT COUNT(*) FROM e_tickets t LEFT JOIN check_ins c ON c.e_ticket_id=t.id
                LEFT JOIN event_officers eo ON eo.event_id=c.event_id AND eo.officer_id=c.officer_id
                WHERE (t.status='used') <> (c.id IS NOT NULL) OR (c.id IS NOT NULL AND (c.event_id<>t.event_id OR eo.id IS NULL))",
            'report_line_snapshot_mismatch' => 'SELECT COUNT(*) FROM booking_items WHERE quantity * unit_price <> subtotal',
            'report_provider_mismatch' => "SELECT COUNT(*) FROM payments p JOIN bookings b ON b.id=p.booking_id
                WHERE p.payment_status IN ('paid','refunded') AND (p.provider<>b.payment_provider OR (p.provider='free' AND p.amount<>0))",
            'report_gross_net_mismatch' => 'SELECT COUNT(*) FROM bookings b JOIN payments p ON p.settled_booking_id=b.id
                LEFT JOIN (SELECT booking_id,SUM(subtotal) AS gross FROM booking_items GROUP BY booking_id) i ON i.booking_id=b.id
                WHERE ' . TicketIssuance::SETTLED . ' AND (i.gross IS NULL OR p.amount<>i.gross + b.admin_fee - b.discount)',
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
