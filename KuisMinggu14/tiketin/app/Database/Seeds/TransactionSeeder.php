<?php

namespace App\Database\Seeds;

use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\Database\Seeder;

/**
 * Contoh transaksi agar dashboard, laporan, dan check-in punya data.
 * Booking lunas memakai counter stok yang sama dengan aplikasi (sold_qty += qty)
 * dan e-ticket diterbitkan oleh TicketService, jadi data konsisten dengan PRD §8.4.
 */
class TransactionSeeder extends Seeder
{
    private array $methods = ['va_bca', 'qris', 'gopay', 'va_bni', 'ovo'];

    public function run()
    {
        mt_srand(2026);

        $customers = ['siti@tiketin.test', 'budi@tiketin.test', 'rina@tiketin.test', 'andi@tiketin.test'];

        // --- Workshop hari ini (demo check-in) ---
        $this->paid('agil@tiketin.test', 'workshop-codeigniter-4', ['Regular' => 1], 6);
        $this->paid('siti@tiketin.test', 'workshop-codeigniter-4', ['Early Bird' => 2], 12, ['Siti Aminah', 'Dewi Lestari']);
        $this->paid('budi@tiketin.test', 'workshop-codeigniter-4', ['Early Bird' => 2], 11, ['Budi Santoso', 'Eko Prasetyo']);
        $this->paid('rina@tiketin.test', 'workshop-codeigniter-4', ['Regular' => 3], 4, ['Rina Wulandari', 'Fajar Nugroho', 'Gita Permata']);
        $this->paid('andi@tiketin.test', 'workshop-codeigniter-4', ['Regular' => 2], 2, ['Andi Saputra', 'Hendra Wijaya']);

        // --- Music Fest: Early Bird sampai habis terjual ---
        $left = 40;
        $i    = 0;
        while ($left > 0) {
            $q = min($left, mt_rand(2, 4));
            $this->paid($customers[$i++ % 4], 'music-fest-2026', ['Early Bird' => $q], mt_rand(9, 13));
            $left -= $q;
        }
        $this->paid('agil@tiketin.test', 'music-fest-2026', ['VIP' => 2], 3, ['Agil Lukman', 'Rizky Maulana']);
        for ($k = 0; $k < 14; $k++) {
            $this->paid($customers[$k % 4], 'music-fest-2026', [mt_rand(0, 3) ? 'Regular' : 'VIP' => mt_rand(1, 4)], mt_rand(0, 9));
        }

        // --- Event lain ---
        for ($k = 0; $k < 9; $k++) {
            $this->paid($customers[$k % 4], 'tech-conference-2026', [mt_rand(0, 2) ? 'Regular' : 'Pro Pass' => mt_rand(1, 3)], mt_rand(0, 12));
        }
        for ($k = 0; $k < 8; $k++) {
            $this->paid($customers[$k % 4], 'food-fest-jatim-2026', [mt_rand(0, 2) ? 'Daily Pass' : 'Family Pack' => mt_rand(1, 2)], mt_rand(0, 8));
        }
        for ($k = 0; $k < 5; $k++) {
            $this->paid($customers[$k % 4], 'pameran-seni-ruang-temu', [mt_rand(0, 1) ? 'Reguler' : 'Pelajar' => mt_rand(1, 3)], mt_rand(0, 4));
        }
        for ($k = 0; $k < 6; $k++) {
            $this->paid($customers[$k % 4], 'meetup-open-source-surabaya', ['Member' => mt_rand(1, 2)], mt_rand(0, 9));
        }
        for ($k = 0; $k < 4; $k++) {
            $this->paid($customers[$k % 4], 'kelas-intensif-utbk-2027', ['Peserta Umum' => 1], mt_rand(0, 6), null, 'free');
        }
        for ($k = 0; $k < 3; $k++) {
            $this->paid($customers[$k % 4], 'teater-musikal-bawang', ['Tribun Utama' => mt_rand(2, 4)], mt_rand(0, 2));
        }

        // --- Event yang sudah lewat (laporan kehadiran) ---
        $this->paid('agil@tiketin.test', 'seminar-ai-umkm', ['Regular' => 1], 28);
        for ($k = 0; $k < 12; $k++) {
            $this->paid($customers[$k % 4], 'seminar-ai-umkm', ['Regular' => mt_rand(1, 3)], mt_rand(22, 40));
        }

        $this->checkIns();

        // --- Booking pending & expired lewat BookingService (reservasi stok sungguhan) ---
        $service = new BookingService();
        $agil    = $this->user('agil@tiketin.test');
        $tech    = $this->event('tech-conference-2026');
        $service->create($agil, $tech, [$this->ticket($tech['id'], 'Pro Pass')['id'] => 2],
            ['name' => 'Agil Lukman', 'email' => 'agil@tiketin.test', 'phone' => '081234567890'],
            [$this->ticket($tech['id'], 'Pro Pass')['id'] => [['name' => 'Agil Lukman', 'email' => 'agil@tiketin.test'], ['name' => 'Rizky Maulana', 'email' => 'rizky@mail.test']]]);

        $budi  = $this->user('budi@tiketin.test');
        $food  = $this->event('food-fest-jatim-2026');
        $exp   = $service->create($budi, $food, [$this->ticket($food['id'], 'Daily Pass')['id'] => 3],
            ['name' => 'Budi Santoso', 'email' => 'budi@tiketin.test', 'phone' => '081234567892'], []);
        // Simulasikan customer tidak membayar sampai batas waktu
        $this->db->table('bookings')->where('id', $exp['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'created_at' => date('Y-m-d H:i:s', strtotime('-76 minutes'))]);
        $service->expireOverdue();

        // Log callback contoh: signature palsu yang ditolak
        $this->db->table('payment_logs')->insert([
            'payment_id' => null, 'gateway_event_id' => 'evt_forged0001',
            'payload' => '{"event_id":"evt_forged0001","reference":"PAY-FAKE","status":"paid","amount":1}',
            'signature_valid' => 0, 'result' => 'rejected: signature tidak valid',
            'processed_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
        ]);
    }

    /** Booking lunas (bypass periode jual karena data historis). */
    private function paid(string $email, string $slug, array $items, int $daysAgo, ?array $names = null, ?string $method = null): void
    {
        $user  = $this->user($email);
        $event = $this->event($slug);
        $paid  = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days " . mt_rand(8, 21) . ':' . str_pad((string) mt_rand(0, 59), 2, '0', STR_PAD_LEFT)));
        if ($paid > date('Y-m-d H:i:s')) {
            $paid = date('Y-m-d H:i:s', strtotime('-' . mt_rand(5, 120) . ' minutes'));
        }

        $sub  = 0;
        $rows = [];
        foreach ($items as $tname => $qty) {
            $t      = $this->ticket($event['id'], $tname);
            $sub   += $t['price'] * $qty;
            $rows[] = [$t, $qty];
        }
        $fee  = $sub > 0 ? 5000 : 0;
        $code = 'TKN-' . date('ymd', strtotime($paid)) . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->table('bookings')->insert([
            'booking_code' => $code, 'user_id' => $user['id'], 'event_id' => $event['id'],
            'contact_name' => $user['name'], 'contact_email' => $user['email'], 'contact_phone' => $user['phone'],
            'booking_date' => date('Y-m-d H:i:s', strtotime($paid) - 300), 'subtotal' => $sub, 'admin_fee' => $fee,
            'discount' => 0, 'total_amount' => $sub + $fee, 'status' => 'paid',
            'expired_at' => date('Y-m-d H:i:s', strtotime($paid) + 600), 'paid_at' => $paid,
            'created_at' => date('Y-m-d H:i:s', strtotime($paid) - 300), 'updated_at' => $paid,
        ]);
        $bookingId = $this->db->insertID();

        $n = 0;
        foreach ($rows as [$t, $qty]) {
            $att = [];
            for ($i = 0; $i < $qty; $i++, $n++) {
                $nm    = $names[$n] ?? ($i === 0 ? $user['name'] : $user['name'] . ' (Tamu ' . $i . ')');
                $att[] = ['name' => $nm, 'email' => $i === 0 ? $user['email'] : strtolower(strtok($nm, ' ')) . $n . '@mail.test'];
            }
            $this->db->table('booking_items')->insert([
                'booking_id' => $bookingId, 'ticket_category_id' => $t['id'], 'ticket_name' => $t['ticket_name'],
                'quantity' => $qty, 'unit_price' => $t['price'], 'subtotal' => $t['price'] * $qty,
                'attendees' => json_encode($att),
            ]);
            $this->db->query('UPDATE ticket_categories SET sold_qty = sold_qty + ? WHERE id = ?', [$qty, $t['id']]);
        }

        $method ??= $this->methods[array_rand($this->methods)];
        $this->db->table('payments')->insert([
            'booking_id' => $bookingId,
            'payment_reference' => 'PAY-' . date('ymdHis', strtotime($paid)) . '-' . strtoupper(bin2hex(random_bytes(2))),
            'payment_method' => $method, 'amount' => $sub + $fee, 'payment_status' => 'paid', 'paid_at' => $paid,
            'created_at' => date('Y-m-d H:i:s', strtotime($paid) - 120), 'updated_at' => $paid,
        ]);
        $payId = $this->db->insertID();
        if ($method !== 'free') {
            $this->db->table('payment_logs')->insert([
                'payment_id' => $payId, 'gateway_event_id' => 'evt_' . bin2hex(random_bytes(8)),
                'payload' => json_encode(['status' => 'paid', 'amount' => $sub + $fee, 'method' => $method]),
                'signature_valid' => 1, 'result' => 'processed: lunas', 'processed_at' => $paid,
            ]);
        }

        (new TicketService())->issueForBooking($bookingId);
        $this->db->table('e_tickets')->where('issued_at >', date('Y-m-d H:i:s', strtotime('-1 minute')))
            ->whereIn('booking_item_id', $this->db->table('booking_items')->select('id')->where('booking_id', $bookingId))
            ->update(['issued_at' => $paid]);
    }

    /** Sebagian peserta workshop hari ini sudah check-in; acara lampau ~80% hadir. */
    private function checkIns(): void
    {
        $officer = $this->user('officer@tiketin.test');
        $plan    = [
            'workshop-codeigniter-4' => [5, date('Y-m-d') . ' 08:4'],
            'seminar-ai-umkm'        => [0.8, $this->event('seminar-ai-umkm')['event_date'] . ' 08:5'],
        ];

        foreach ($plan as $slug => [$share, $timePrefix]) {
            $event   = $this->event($slug);
            $tickets = $this->db->table('e_tickets')->select('e_tickets.*')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->join('bookings', 'bookings.id = booking_items.booking_id')
                ->join('users', 'users.id = bookings.user_id')
                ->where('bookings.event_id', $event['id'])
                ->where('users.email !=', $slug === 'workshop-codeigniter-4' ? 'agil@tiketin.test' : '-')
                ->orderBy('e_tickets.id')->get()->getResultArray();

            $count = $share >= 1 ? (int) $share : (int) round(count($tickets) * $share);
            foreach (array_slice($tickets, 0, $count) as $k => $t) {
                $time = $timePrefix . ($k % 10) . ':' . str_pad((string) mt_rand(0, 59), 2, '0', STR_PAD_LEFT);
                $this->db->table('e_tickets')->where('id', $t['id'])->update(['status' => 'used', 'used_at' => $time]);
                $this->db->table('check_ins')->insert([
                    'e_ticket_id' => $t['id'], 'event_id' => $event['id'], 'officer_id' => $officer['id'],
                    'scanned_code' => $t['qr_token'], 'checkin_time' => $time, 'status' => 'success',
                    'note' => 'Check-in berhasil. Selamat datang!',
                ]);
            }
        }
    }

    private function user(string $email): array
    {
        return array_merge(
            $this->db->table('users')->select('users.*, roles.role_name AS role')->join('roles', 'roles.id = users.role_id')
                ->where('email', $email)->get()->getRowArray(),
            [],
        );
    }

    private function event(string $slug): array
    {
        return $this->db->table('events')->where('slug', $slug)->get()->getRowArray();
    }

    private function ticket(int $eventId, string $name): array
    {
        return $this->db->table('ticket_categories')->where(['event_id' => $eventId, 'ticket_name' => $name])->get()->getRowArray();
    }
}
