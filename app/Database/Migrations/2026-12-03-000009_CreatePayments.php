<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreatePayments extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE payments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_id BIGINT UNSIGNED NOT NULL,
                payment_reference VARCHAR(120) COLLATE utf8mb4_bin NOT NULL UNIQUE,
                payment_method VARCHAR(40) NOT NULL,
                amount DECIMAL(14,2) NOT NULL,
                payment_status ENUM('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
                paid_at DATETIME NULL,
                settled_booking_id BIGINT UNSIGNED GENERATED ALWAYS AS
                    (CASE WHEN payment_status IN ('paid','refunded') THEN booking_id ELSE NULL END) STORED,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (settled_booking_id),
                INDEX payment_booking_status (booking_id, payment_status),
                FOREIGN KEY (booking_id) REFERENCES bookings(id),
                CONSTRAINT payment_amount CHECK (amount >= 0),
                CONSTRAINT settled_payment_time CHECK (payment_status NOT IN ('paid','refunded') OR paid_at IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('payments');
    }
}
