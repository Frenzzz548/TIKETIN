<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddBookingPaymentOperations extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE bookings
                ADD request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
                ADD request_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
                ADD payment_provider VARCHAR(20) NOT NULL DEFAULT 'legacy',
                ADD close_intent ENUM('cancelled','expired') NULL,
                ADD UNIQUE KEY booking_request_unique (user_id, request_key)
            SQL);
        $this->db->query(<<<'SQL'
            ALTER TABLE payments
                ADD provider VARCHAR(20) NOT NULL DEFAULT 'legacy',
                ADD provider_state VARCHAR(40) NULL,
                ADD external_transaction_id VARCHAR(120) NULL,
                ADD checkout_url VARCHAR(255) NULL,
                ADD reconciliation_reason VARCHAR(80) NULL,
                ADD reconciled_at DATETIME NULL,
                ADD active_booking_id BIGINT UNSIGNED GENERATED ALWAYS AS
                    (CASE WHEN payment_status = 'pending' AND provider <> 'legacy' THEN booking_id ELSE NULL END) STORED,
                ADD UNIQUE KEY payment_active_booking_unique (active_booking_id),
                ADD KEY payment_reconcile_idx (provider, payment_status, reconciled_at, id)
            SQL);
    }

    public function down()
    {
        $this->db->query('ALTER TABLE payments DROP KEY payment_active_booking_unique, DROP KEY payment_reconcile_idx,
            DROP COLUMN active_booking_id, DROP COLUMN provider, DROP COLUMN provider_state, DROP COLUMN external_transaction_id,
            DROP COLUMN checkout_url, DROP COLUMN reconciliation_reason, DROP COLUMN reconciled_at');
        $this->db->query('ALTER TABLE bookings DROP KEY booking_request_unique, DROP COLUMN request_key,
            DROP COLUMN request_fingerprint, DROP COLUMN payment_provider, DROP COLUMN close_intent');
    }
}
