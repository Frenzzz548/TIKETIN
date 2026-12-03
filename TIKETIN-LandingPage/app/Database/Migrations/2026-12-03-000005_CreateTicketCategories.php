<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateTicketCategories extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE ticket_categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                event_id BIGINT UNSIGNED NOT NULL,
                ticket_name VARCHAR(100) NOT NULL,
                price DECIMAL(14,2) NOT NULL,
                quota INT UNSIGNED NOT NULL,
                reserved_qty INT UNSIGNED NOT NULL DEFAULT 0,
                sold_qty INT UNSIGNED NOT NULL DEFAULT 0,
                max_per_order INT UNSIGNED NOT NULL,
                sale_start DATETIME NOT NULL,
                sale_end DATETIME NOT NULL,
                status ENUM('active','inactive') NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (event_id, ticket_name),
                UNIQUE (id, event_id),
                INDEX ticket_sale_window (event_id, status, sale_end, sale_start),
                FOREIGN KEY (event_id) REFERENCES events(id),
                CONSTRAINT ticket_inventory CHECK (reserved_qty + sold_qty <= quota),
                CONSTRAINT ticket_sale_terms CHECK (price >= 0 AND max_per_order > 0 AND sale_end > sale_start)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down()
    {
        $this->forge->dropTable('ticket_categories');
    }
}
