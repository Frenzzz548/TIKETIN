<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateActivityLogs extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE activity_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NULL,
                activity VARCHAR(80) NOT NULL,
                description TEXT NOT NULL,
                ip_address VARCHAR(45) NULL,
                created_at DATETIME NOT NULL,
                INDEX activity_user_time (user_id, created_at),
                FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('activity_logs');
    }
}
