<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreatePaymentLogs extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE payment_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                payment_id BIGINT UNSIGNED NULL,
                gateway_event_id VARCHAR(160) COLLATE utf8mb4_bin NULL UNIQUE,
                payload JSON NOT NULL,
                signature_valid TINYINT UNSIGNED NOT NULL DEFAULT 0,
                received_at DATETIME NOT NULL,
                processed_at DATETIME NULL,
                FOREIGN KEY (payment_id) REFERENCES payments(id),
                CONSTRAINT signature_boolean CHECK (signature_valid IN (0,1)),
                CONSTRAINT gateway_id_verified CHECK (gateway_event_id IS NULL OR signature_valid = 1)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('payment_logs');
    }
}
