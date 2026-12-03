<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateEventOfficers extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE event_officers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                event_id BIGINT UNSIGNED NOT NULL,
                officer_id BIGINT UNSIGNED NOT NULL,
                assigned_at DATETIME NOT NULL,
                UNIQUE (event_id, officer_id),
                FOREIGN KEY (event_id) REFERENCES events(id),
                FOREIGN KEY (officer_id) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('event_officers');
    }
}
