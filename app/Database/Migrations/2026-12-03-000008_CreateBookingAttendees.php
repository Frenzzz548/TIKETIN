<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateBookingAttendees extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE booking_attendees (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_item_id BIGINT UNSIGNED NOT NULL,
                event_id BIGINT UNSIGNED NOT NULL,
                unit_number INT UNSIGNED NOT NULL,
                attendee_name VARCHAR(120) NOT NULL,
                attendee_email VARCHAR(254) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (booking_item_id, unit_number),
                UNIQUE (id, event_id),
                FOREIGN KEY (booking_item_id, event_id) REFERENCES booking_items(id, event_id),
                CONSTRAINT attendee_unit_positive CHECK (unit_number > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('booking_attendees');
    }
}
