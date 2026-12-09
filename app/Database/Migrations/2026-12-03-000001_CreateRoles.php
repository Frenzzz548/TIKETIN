<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateRoles extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE roles (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                role_name VARCHAR(24) NOT NULL UNIQUE,
                description VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('roles');
    }
}
