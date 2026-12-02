<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tabel 9, 10, 12 PRD: e_tickets, check_ins, activity_logs. */
class CreateTicketTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_item_id' => ['type' => 'INT', 'unsigned' => true],
            'ticket_code'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'attendee_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'attendee_email'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'qr_token'        => ['type' => 'CHAR', 'constraint' => 40],  // token acak, bukan nomor urut
            'status'          => ['type' => 'ENUM', 'constraint' => ['valid', 'used', 'cancelled'], 'default' => 'valid'],
            'issued_at'       => ['type' => 'DATETIME'],
            'used_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('ticket_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addKey('booking_item_id');
        $this->forge->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('e_tickets');

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'e_ticket_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true], // null bila QR tidak dikenal
            'event_id'     => ['type' => 'INT', 'unsigned' => true],
            'officer_id'   => ['type' => 'INT', 'unsigned' => true],
            'scanned_code' => ['type' => 'VARCHAR', 'constraint' => 60],
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'ENUM', 'constraint' => ['success', 'rejected'], 'default' => 'success'],
            'note'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['event_id', 'status']);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('check_ins');

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'activity'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('activity_logs');
    }

    public function down(): void
    {
        $this->forge->dropTable('activity_logs', true);
        $this->forge->dropTable('check_ins', true);
        $this->forge->dropTable('e_tickets', true);
    }
}
