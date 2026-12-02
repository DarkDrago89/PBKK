<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/** Role (PRD §3) + akun demo untuk setiap role. */
class UserSeeder extends Seeder
{
    public function run()
    {
        $this->db->table('roles')->insertBatch([
            ['role_name' => 'admin', 'label' => 'Super Admin', 'description' => 'Akses penuh: pengguna, acara, transaksi, konfigurasi, laporan.'],
            ['role_name' => 'organizer', 'label' => 'Event Organizer', 'description' => 'Mengelola acara, kategori tiket, kuota, peserta, dan laporan acaranya.'],
            ['role_name' => 'officer', 'label' => 'Ticket Officer', 'description' => 'Memindai QR Code dan memvalidasi tiket di lokasi acara.'],
            ['role_name' => 'customer', 'label' => 'Customer', 'description' => 'Mencari acara, memesan, membayar, dan mengunduh e-ticket.'],
        ]);
        $role = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');

        $users = [
            ['admin', 'Admin TIKETIN', 'admin@tiketin.test', 'admin123', '081100000001', 'TIKETIN'],
            ['organizer', 'Nadia Rahma', 'organizer@tiketin.test', 'organizer123', '081200000001', 'Nusantara Creative Events'],
            ['organizer', 'Raka Pratama', 'kodekita@tiketin.test', 'organizer123', '081200000002', 'Komunitas KodeKita Surabaya'],
            ['officer', 'Dimas Petugas', 'officer@tiketin.test', 'officer123', '081300000001', null],
            ['officer', 'Lala Petugas', 'officer2@tiketin.test', 'officer123', '081300000002', null],
            ['customer', 'Agil Lukman', 'agil@tiketin.test', 'customer123', '081234567890', null],
            ['customer', 'Siti Aminah', 'siti@tiketin.test', 'customer123', '081234567891', null],
            ['customer', 'Budi Santoso', 'budi@tiketin.test', 'customer123', '081234567892', null],
            ['customer', 'Rina Wulandari', 'rina@tiketin.test', 'customer123', '081234567893', null],
            ['customer', 'Andi Saputra', 'andi@tiketin.test', 'customer123', '081234567894', null],
        ];

        $model = model(UserModel::class);
        foreach ($users as [$r, $name, $email, $pass, $phone, $org]) {
            $model->insert([
                'role_id' => $role[$r], 'name' => $name, 'email' => $email, 'password' => $pass,
                'phone' => $phone, 'organization' => $org, 'status' => 'active',
            ]);
        }
    }
}
