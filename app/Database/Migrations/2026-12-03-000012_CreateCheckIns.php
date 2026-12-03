<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateCheckIns extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE check_ins (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                e_ticket_id BIGINT UNSIGNED NOT NULL UNIQUE,
                event_id BIGINT UNSIGNED NOT NULL,
                officer_id BIGINT UNSIGNED NOT NULL,
                checkin_time DATETIME NOT NULL,
                FOREIGN KEY (e_ticket_id, event_id) REFERENCES e_tickets(id, event_id),
                FOREIGN KEY (event_id, officer_id) REFERENCES event_officers(event_id, officer_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('check_ins');
    }
}
