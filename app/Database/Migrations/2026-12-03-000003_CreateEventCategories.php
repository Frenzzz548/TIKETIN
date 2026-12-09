<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateEventCategories extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE event_categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                category_name VARCHAR(100) NOT NULL UNIQUE,
                slug VARCHAR(80) NOT NULL UNIQUE,
                description VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('event_categories');
    }
}
