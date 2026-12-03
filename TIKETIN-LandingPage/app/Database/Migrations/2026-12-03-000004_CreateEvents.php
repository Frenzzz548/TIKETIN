<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateEvents extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE events (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                organizer_id BIGINT UNSIGNED NOT NULL,
                category_id BIGINT UNSIGNED NOT NULL,
                event_name VARCHAR(160) NOT NULL,
                slug VARCHAR(160) NOT NULL UNIQUE,
                description TEXT NOT NULL,
                poster VARCHAR(255) NULL,
                poster_alt VARCHAR(180) NULL,
                event_date DATE NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                venue VARCHAR(150) NOT NULL,
                address VARCHAR(255) NOT NULL,
                status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                INDEX events_public_date (status, deleted_at, event_date, start_time, id),
                INDEX events_category_public (category_id, status, deleted_at, event_date),
                FOREIGN KEY (organizer_id) REFERENCES event_owners(id),
                FOREIGN KEY (category_id) REFERENCES event_categories(id),
                CONSTRAINT event_time_order CHECK (end_time > start_time)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('events');
    }
}
