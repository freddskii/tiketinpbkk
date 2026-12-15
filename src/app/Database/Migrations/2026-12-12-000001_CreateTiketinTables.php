<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** The 14 tables of PRD section 8 / Lampiran A (MySQL 8.4, InnoDB). */
class CreateTiketinTables extends Migration
{
    private const TABLES = [
        'roles' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role_name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255) NULL",
        'users' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(191) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(20) NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (role_id) REFERENCES roles(id)",
        'password_resets' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            FOREIGN KEY (user_id) REFERENCES users(id)",
        'event_categories' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_name VARCHAR(100) NOT NULL UNIQUE,
            description VARCHAR(255) NULL",
        'events' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            organizer_id BIGINT UNSIGNED NOT NULL,
            category_id BIGINT UNSIGNED NOT NULL,
            event_name VARCHAR(150) NOT NULL,
            slug VARCHAR(180) NOT NULL UNIQUE,
            description TEXT NULL,
            poster VARCHAR(255) NULL,
            event_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            venue VARCHAR(150) NOT NULL,
            address TEXT NOT NULL,
            status ENUM('draft','published','completed','cancelled','archived') NOT NULL DEFAULT 'draft',
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            KEY ix_events_status_date (status, event_date),
            FOREIGN KEY (organizer_id) REFERENCES users(id),
            FOREIGN KEY (category_id) REFERENCES event_categories(id)",
        'event_officers' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            officer_id BIGINT UNSIGNED NOT NULL,
            assigned_at DATETIME NOT NULL,
            UNIQUE KEY ux_event_officer (event_id, officer_id),
            FOREIGN KEY (event_id) REFERENCES events(id),
            FOREIGN KEY (officer_id) REFERENCES users(id)",
        'ticket_categories' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            ticket_name VARCHAR(100) NOT NULL,
            price DECIMAL(12,2) NOT NULL,
            quota INT UNSIGNED NOT NULL,
            reserved_qty INT UNSIGNED NOT NULL DEFAULT 0,
            sold_qty INT UNSIGNED NOT NULL DEFAULT 0,
            max_per_order INT UNSIGNED NOT NULL DEFAULT 5,
            sale_start DATETIME NOT NULL,
            sale_end DATETIME NOT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            deleted_at DATETIME NULL,
            CONSTRAINT ck_stock CHECK (reserved_qty + sold_qty <= quota),
            FOREIGN KEY (event_id) REFERENCES events(id)",
        // booker_* is the FR-030 contact for the order; it is kept apart from the account that placed it.
        'bookings' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            booking_code VARCHAR(30) NOT NULL UNIQUE,
            user_id BIGINT UNSIGNED NOT NULL,
            event_id BIGINT UNSIGNED NOT NULL,
            booker_name VARCHAR(100) NOT NULL,
            booker_email VARCHAR(191) NOT NULL,
            booker_phone VARCHAR(20) NULL,
            booking_date DATETIME NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL,
            admin_fee DECIMAL(12,2) NOT NULL,
            discount DECIMAL(12,2) NOT NULL DEFAULT 0,
            total_amount DECIMAL(12,2) NOT NULL,
            status ENUM('pending','paid','expired','cancelled','refunded') NOT NULL DEFAULT 'pending',
            expired_at DATETIME NOT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            KEY ix_bookings_status (status, expired_at),
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (event_id) REFERENCES events(id)",
        'booking_items' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            booking_id BIGINT UNSIGNED NOT NULL,
            ticket_category_id BIGINT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            unit_price DECIMAL(12,2) NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL,
            attendees JSON NULL,
            FOREIGN KEY (booking_id) REFERENCES bookings(id),
            FOREIGN KEY (ticket_category_id) REFERENCES ticket_categories(id)",
        'payments' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            booking_id BIGINT UNSIGNED NOT NULL,
            payment_reference VARCHAR(100) NOT NULL UNIQUE,
            payment_method VARCHAR(50) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            payment_status ENUM('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
            paid_at DATETIME NULL,
            refunded_at DATETIME NULL,
            refund_note VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (booking_id) REFERENCES bookings(id)",
        // verified_event_id is unique only for correctly signed callbacks, so forged ones cannot block real ones.
        'payment_logs' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            payment_id BIGINT UNSIGNED NULL,
            gateway_event_id VARCHAR(100) NULL,
            payload JSON NOT NULL,
            signature_valid BOOLEAN NOT NULL,
            processed_at DATETIME NOT NULL,
            verified_event_id VARCHAR(100) GENERATED ALWAYS AS (IF(signature_valid = 1, gateway_event_id, NULL)) STORED,
            UNIQUE KEY ux_paylog_event (verified_event_id),
            FOREIGN KEY (payment_id) REFERENCES payments(id)",
        'e_tickets' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            booking_item_id BIGINT UNSIGNED NOT NULL,
            ticket_code VARCHAR(30) NOT NULL UNIQUE,
            attendee_name VARCHAR(100) NOT NULL,
            attendee_email VARCHAR(191) NOT NULL,
            qr_token CHAR(64) NOT NULL UNIQUE,
            status ENUM('valid','used','cancelled') NOT NULL DEFAULT 'valid',
            issued_at DATETIME NOT NULL,
            FOREIGN KEY (booking_item_id) REFERENCES booking_items(id)",
        // Rejected scans are recorded too; only one *successful* check-in per ticket is possible.
        'check_ins' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            e_ticket_id BIGINT UNSIGNED NULL,
            officer_id BIGINT UNSIGNED NOT NULL,
            checkin_time DATETIME NOT NULL,
            status ENUM('success','rejected') NOT NULL,
            success_ticket_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(status = 'success', e_ticket_id, NULL)) VIRTUAL,
            UNIQUE KEY ux_checkin_success (success_ticket_id),
            FOREIGN KEY (e_ticket_id) REFERENCES e_tickets(id),
            FOREIGN KEY (officer_id) REFERENCES users(id)",
        'activity_logs' => "
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NULL,
            activity VARCHAR(100) NOT NULL,
            description TEXT NULL,
            ip_address VARCHAR(45) NULL,
            created_at DATETIME NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id)",
    ];

    public function up()
    {
        foreach (self::TABLES as $name => $columns) {
            $table = $this->db->prefixTable($name);
            // REFERENCES targets need the same table prefix as the tables themselves
            $columns = preg_replace('/REFERENCES (\w+)/', 'REFERENCES ' . $this->db->getPrefix() . '$1', $columns);
            $columns = str_replace('CONSTRAINT ck_stock ', '', $columns);
            $this->db->query("CREATE TABLE {$table} ({$columns}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down()
    {
        foreach (array_reverse(array_keys(self::TABLES)) as $name) {
            $this->forge->dropTable($name, true);
        }
    }
}
