<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateBookingItems extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE booking_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_id BIGINT UNSIGNED NOT NULL,
                ticket_category_id BIGINT UNSIGNED NOT NULL,
                event_id BIGINT UNSIGNED NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                unit_price DECIMAL(14,2) NOT NULL,
                subtotal DECIMAL(14,2) NOT NULL,
                UNIQUE (booking_id, ticket_category_id),
                UNIQUE (id, event_id),
                FOREIGN KEY (booking_id, event_id) REFERENCES bookings(id, event_id),
                FOREIGN KEY (ticket_category_id, event_id) REFERENCES ticket_categories(id, event_id),
                CONSTRAINT booking_item_amount CHECK (quantity > 0 AND unit_price >= 0 AND subtotal = quantity * unit_price)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('booking_items');
    }
}
