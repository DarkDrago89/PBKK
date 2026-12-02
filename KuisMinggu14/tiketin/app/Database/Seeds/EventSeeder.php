<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * 5 kategori jenis tiket (PRD §1.3) + 10 acara contoh.
 * Tanggal dibuat relatif terhadap hari ini agar demo selalu "hidup":
 * satu acara berlangsung HARI INI (untuk demo check-in), satu sudah lewat (laporan kehadiran).
 */
class EventSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('event_categories')->insertBatch([
            ['category_name' => 'Seminar & Workshop', 'slug' => 'seminar-workshop', 'icon' => 'bi-mic', 'color' => '#2563EB', 'description' => 'Seminar, talkshow, pelatihan, dan workshop.', 'created_at' => $now],
            ['category_name' => 'Konser & Pertunjukan', 'slug' => 'konser-pertunjukan', 'icon' => 'bi-music-note-beamed', 'color' => '#DB2777', 'description' => 'Konser musik, teater, dan seni pertunjukan.', 'created_at' => $now],
            ['category_name' => 'Pendidikan', 'slug' => 'pendidikan', 'icon' => 'bi-mortarboard', 'color' => '#059669', 'description' => 'Kelas, bimbingan belajar, dan kegiatan pendidikan.', 'created_at' => $now],
            ['category_name' => 'Festival & Pameran', 'slug' => 'festival-pameran', 'icon' => 'bi-balloon', 'color' => '#EA580C', 'description' => 'Festival kuliner, pameran seni, dan expo.', 'created_at' => $now],
            ['category_name' => 'Komunitas', 'slug' => 'komunitas', 'icon' => 'bi-people', 'color' => '#7C3AED', 'description' => 'Meetup, gathering, dan kegiatan komunitas.', 'created_at' => $now],
        ]);

        $org1 = $this->userId('organizer@tiketin.test');
        $org2 = $this->userId('kodekita@tiketin.test');
        $d    = static fn (int $days) => date('Y-m-d', strtotime("{$days} days"));
        $dt   = static fn (int $days, string $time = '00:00') => date('Y-m-d', strtotime("{$days} days")) . " {$time}:00";

        // [org, cat, name, slug, days, start, end, venue, address, city, status, desc, tickets[name, desc, price, quota, max, saleStartDays, saleEndDays]]
        $events = [
            [$org2, 1, 'Workshop CodeIgniter 4: Membangun Aplikasi Tiket', 'workshop-codeigniter-4', 0, '09:00', '15:00',
                'Gedung Riset Terpadu Lt. 3', 'Jl. Teknik Kimia, Keputih, Sukolilo', 'Surabaya', 'published',
                'Workshop sehari membangun aplikasi pemesanan tiket dengan CodeIgniter 4: MVC, migration, filter RBAC, service layer, transaksi database, hingga QR Code e-ticket. Peserta membawa laptop sendiri.',
                [['Early Bird', 'Harga spesial pendaftar awal', 50000, 30, 2, -20, -7], ['Regular', 'Termasuk sertifikat & snack', 75000, 60, 3, -20, 0]]],
            [$org1, 2, 'Music Fest 2026: Suara Nusantara', 'music-fest-2026', 18, '16:00', '23:00',
                'Gelora Bung Karno Madya', 'Jl. Pintu Satu Senayan, Gelora', 'Jakarta', 'published',
                'Festival musik tahunan dengan 15 musisi lintas genre di dua panggung. Area festival dibuka pukul 15.00 WIB, tersedia food court dan merchandise resmi.',
                [['Early Bird', 'Akses festival (terbatas)', 150000, 40, 4, -30, 17], ['Regular', 'Akses festival satu hari', 250000, 300, 5, -30, 17], ['VIP', 'Area depan panggung + lounge', 500000, 50, 4, -30, 17]]],
            [$org1, 1, 'Tech Conference 2026: AI untuk Indonesia', 'tech-conference-2026', 12, '08:30', '17:00',
                'ICE BSD Hall 5', 'Jl. BSD Grand Boulevard, Pagedangan', 'Tangerang', 'published',
                'Konferensi teknologi dengan 20 pembicara praktisi AI, cloud, dan keamanan siber. Termasuk sesi networking dan job fair.',
                [['Regular', 'Akses seluruh sesi utama', 75000, 200, 5, -20, 11], ['Pro Pass', 'Sesi utama + workshop + makan siang', 150000, 60, 3, -20, 11]]],
            [$org1, 4, 'Food Fest Jatim 2026', 'food-fest-jatim-2026', 25, '10:00', '22:00',
                'Taman Bungkul', 'Jl. Taman Bungkul, Darmo, Wonokromo', 'Surabaya', 'published',
                'Festival kuliner khas Jawa Timur dengan 120 tenant UMKM, demo masak, dan panggung musik akustik setiap malam.',
                [['Daily Pass', 'Masuk satu hari', 25000, 500, 6, -10, 24], ['Family Pack', 'Berlaku 4 orang', 80000, 100, 2, -10, 24]]],
            [$org2, 3, 'Kelas Intensif Persiapan UTBK 2027', 'kelas-intensif-utbk-2027', 9, '08:00', '12:00',
                'Perpustakaan Kota Surabaya', 'Jl. Rungkut Asri Tengah No. 5', 'Surabaya', 'published',
                'Kelas gratis persiapan UTBK: strategi mengerjakan TPS dan literasi, simulasi tryout, dan konsultasi jurusan bersama mahasiswa PTN.',
                [['Peserta Umum', 'Gratis, kuota terbatas', 0, 80, 1, -7, 8]]],
            [$org1, 4, 'Pameran Seni Rupa Kontemporer "Ruang Temu"', 'pameran-seni-ruang-temu', 30, '10:00', '20:00',
                'Jogja National Museum', 'Jl. Prof. Ki Amri Yogyakarta No. 1', 'Yogyakarta', 'published',
                'Pameran 60 karya perupa muda Indonesia: lukisan, instalasi, dan seni digital interaktif. Termasuk tur kuratorial setiap pukul 14.00.',
                [['Reguler', 'Tiket masuk pameran', 35000, 400, 6, -5, 29], ['Pelajar', 'Wajib menunjukkan kartu pelajar', 20000, 150, 4, -5, 29]]],
            [$org2, 5, 'Meetup Komunitas Open Source Surabaya', 'meetup-open-source-surabaya', 6, '18:30', '21:00',
                'Coworking Space Koridor', 'Jl. Tunjungan No. 7', 'Surabaya', 'published',
                'Meetup bulanan pegiat open source: lightning talk, sesi kontribusi pertama ke GitHub, dan networking santai.',
                [['Member', 'Termasuk kopi & snack', 20000, 60, 2, -10, 5]]],
            [$org1, 2, 'Teater Musikal "Bawang Merah Bawang Putih"', 'teater-musikal-bawang', 40, '19:00', '21:30',
                'Teater Tertutup Dago Tea House', 'Jl. Bukit Dago Utara No. 53', 'Bandung', 'published',
                'Pertunjukan teater musikal keluarga dengan 40 pemain dan orkestra live. Durasi 150 menit dengan satu kali jeda.',
                [['Balkon', 'Kursi balkon', 120000, 120, 6, -3, 39], ['Tribun Utama', 'Kursi tengah', 200000, 150, 6, -3, 39]]],
            [$org1, 1, 'Seminar Nasional AI untuk UMKM', 'seminar-ai-umkm', -20, '09:00', '13:00',
                'Hotel Santika Premiere', 'Jl. Pandegiling No. 45', 'Surabaya', 'published',
                'Seminar pemanfaatan AI untuk pemasaran dan operasional UMKM. Sudah terlaksana.',
                [['Regular', 'Termasuk e-sertifikat', 50000, 100, 3, -45, -21]]],
            [$org2, 3, 'Lomba Robotik Pelajar 2027', 'lomba-robotik-pelajar-2027', 60, '07:30', '16:00',
                'Gedung Serbaguna Kampus', 'Jl. Raya Kampus No. 1', 'Surabaya', 'review',
                'Kompetisi robotik tingkat SMA/SMK se-Jawa Timur kategori line follower dan sumo robot.',
                [['Tim Peserta', 'Pendaftaran per tim (3 orang)', 150000, 40, 1, 1, 50]]],
        ];

        foreach ($events as [$org, $cat, $name, $slug, $days, $start, $end, $venue, $addr, $city, $status, $desc, $tickets]) {
            $this->db->table('events')->insert([
                'organizer_id' => $org, 'category_id' => $cat, 'event_name' => $name, 'slug' => $slug,
                'description' => $desc, 'poster' => null, 'event_date' => $d($days),
                'start_time' => "{$start}:00", 'end_time' => "{$end}:00", 'venue' => $venue, 'address' => $addr,
                'city' => $city, 'status' => $status,
                'created_at' => $dt(min(-1, $days - 30), '10:00'), 'updated_at' => $now,
            ]);
            $eventId = $this->db->insertID();

            foreach ($tickets as [$tname, $tdesc, $price, $quota, $max, $s, $e]) {
                // Penjualan paling lambat ditutup saat acara dimulai
                $saleEnd = $e >= $days ? $d($days) . " {$start}:00" : $dt($e, '23:59');
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $eventId, 'ticket_name' => $tname, 'description' => $tdesc, 'price' => $price,
                    'quota' => $quota, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => $max,
                    'sale_start' => $dt($s, '08:00'), 'sale_end' => $saleEnd, 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Penugasan petugas check-in
        $o1 = $this->userId('officer@tiketin.test');
        $o2 = $this->userId('officer2@tiketin.test');
        foreach ([['workshop-codeigniter-4', $o1], ['music-fest-2026', $o1], ['tech-conference-2026', $o1],
            ['seminar-ai-umkm', $o1], ['food-fest-jatim-2026', $o2], ['workshop-codeigniter-4', $o2]] as [$slug, $off]) {
            $this->db->table('event_officers')->insert([
                'event_id' => $this->db->table('events')->where('slug', $slug)->get()->getRow()->id,
                'officer_id' => $off, 'assigned_at' => $now,
            ]);
        }
    }

    private function userId(string $email): int
    {
        return (int) $this->db->table('users')->where('email', $email)->get()->getRow()->id;
    }
}
