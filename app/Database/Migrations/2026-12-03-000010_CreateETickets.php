<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateETickets extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE e_tickets (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_attendee_id BIGINT UNSIGNED NOT NULL UNIQUE,
                event_id BIGINT UNSIGNED NOT NULL,
                ticket_code VARCHAR(40) NOT NULL UNIQUE,
                qr_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
                status ENUM('valid','used','cancelled') NOT NULL DEFAULT 'valid',
                issued_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (id, event_id),
                FOREIGN KEY (booking_attendee_id, event_id) REFERENCES booking_attendees(id, event_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('e_tickets');
    }
}
