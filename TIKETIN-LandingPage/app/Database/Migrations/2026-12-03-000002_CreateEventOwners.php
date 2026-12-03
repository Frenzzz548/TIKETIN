<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateEventOwners extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE event_owners (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL UNIQUE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('event_owners');
    }
}
