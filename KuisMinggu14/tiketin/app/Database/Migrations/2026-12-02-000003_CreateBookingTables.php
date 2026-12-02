<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tabel 6, 7, 8, 11 PRD: bookings, booking_items, payments, payment_logs. */
class CreateBookingTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_code'  => ['type' => 'VARCHAR', 'constraint' => 30],
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            'event_id'      => ['type' => 'INT', 'unsigned' => true],
            'contact_name'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'contact_email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'contact_phone' => ['type' => 'VARCHAR', 'constraint' => 20],
            'booking_date'  => ['type' => 'DATETIME'],
            'subtotal'      => ['type' => 'INT', 'unsigned' => true],
            'admin_fee'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'discount'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'total_amount'  => ['type' => 'INT', 'unsigned' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'expired', 'cancelled', 'refunded'], 'default' => 'pending'],
            'expired_at'    => ['type' => 'DATETIME'],
            'paid_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey(['status', 'expired_at']);
        $this->forge->addKey('user_id');
        $this->forge->addKey('event_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('bookings');

        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'         => ['type' => 'INT', 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'unsigned' => true],
            'ticket_name'        => ['type' => 'VARCHAR', 'constraint' => 60],   // snapshot
            'quantity'           => ['type' => 'INT', 'unsigned' => true],
            'unit_price'         => ['type' => 'INT', 'unsigned' => true],      // snapshot harga
            'subtotal'           => ['type' => 'INT', 'unsigned' => true],
            'attendees'          => ['type' => 'TEXT'],                         // JSON [{name,email}] sebelum tiket terbit
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('booking_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('booking_items');

        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'        => ['type' => 'INT', 'unsigned' => true],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'va_number'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'amount'            => ['type' => 'INT', 'unsigned' => true],
            'payment_status'    => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'failed', 'expired', 'refunded'], 'default' => 'pending'],
            'verified_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true], // admin (konfirmasi manual)
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('payment_reference');
        $this->forge->addKey('booking_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payments');

        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'payment_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 60],
            'payload'          => ['type' => 'TEXT'],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'result'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'processed_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('gateway_event_id');
        $this->forge->addKey('payment_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('payment_logs');
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_logs', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('booking_items', true);
        $this->forge->dropTable('bookings', true);
    }
}
