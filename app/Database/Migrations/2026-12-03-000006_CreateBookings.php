<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateBookings extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE bookings (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_code VARCHAR(40) NOT NULL UNIQUE,
                user_id BIGINT UNSIGNED NOT NULL,
                event_id BIGINT UNSIGNED NOT NULL,
                booking_date DATETIME NOT NULL,
                subtotal DECIMAL(14,2) NOT NULL,
                admin_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
                discount DECIMAL(14,2) NOT NULL DEFAULT 0,
                total_amount DECIMAL(14,2) NOT NULL,
                status ENUM('pending','paid','expired','cancelled','refunded') NOT NULL DEFAULT 'pending',
                expired_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (id, event_id),
                INDEX booking_user_date (user_id, booking_date),
                INDEX booking_status_expiry (status, expired_at),
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (event_id) REFERENCES events(id),
                CONSTRAINT booking_amount CHECK (subtotal >= 0 AND admin_fee >= 0 AND discount >= 0 AND total_amount >= 0 AND total_amount = subtotal + admin_fee - discount),
                CONSTRAINT booking_expiry CHECK (expired_at > booking_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('bookings');
    }
}
