<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateUsers extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE users (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                role_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(254) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                phone VARCHAR(24) NULL,
                status ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (role_id) REFERENCES roles(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('users');
    }
}
