# Laporan Kuis Minggu 14: Latihan Web Framework TIKETIN (CodeIgniter 4)

- **Mata Kuliah:** Pemrograman Berbasis Kerangka Kerja (PBKK)
- **Nama:** Agil Lukman Hakim Muchdi
- **NRP/Angkatan:** 5025241037/2024
- **Program Studi:** Teknik Informatika, Institut Teknologi Sepuluh Nopember
- **Materi:** Studi kasus **TIKETIN**, aplikasi pemesanan & manajemen tiket acara berbasis web: pencarian event, pemesanan dengan reservasi stok, pembayaran, e-ticket ber-QR, validasi tiket di lokasi, dan laporan.
- **Framework:** CodeIgniter 4.7.6 · PHP 8.2+ · SQLite / MySQL (`db_tiketin`) · Bootstrap 5.3 · Dompdf · chillerlan/php-qrcode

---

## 1. Pilihan Konsep & PRD

Soal memperbolehkan konsep lain asalkan tetap memenuhi syarat tiket, dengan syarat membuat PRD baru. Tiga opsi dibandingkan, dan rinciannya ada di **[PRD/PRD_TIKETIN_v2.md](PRD/PRD_TIKETIN_v2.md) §0**:

| Opsi | Penilaian |
|---|---|
| A. PRD v1 apa adanya | Konsep tepat dan sesuai gambar referensi, tetapi bagian penting **tidak bisa dibuktikan** di laptop: payment gateway asli butuh akun merchant, email butuh SMTP, PhpSpreadsheet & PHP QR Code klasik butuh `ext-gd`. Aturan stok/callback/check-in juga masih abstrak. |
| B. Konsep lain (mis. tiket acara kampus tanpa pembayaran) | Lebih mudah, tetapi menghilangkan fitur yang diminta soal (pembayaran, jenis tiket konser/festival) dan tidak sesuai 3 gambar alur. |
| **C. PRD v2 = TIKETIN v1 + penyesuaian implementasi** ✅ | Seluruh ruang lingkup v1 dipertahankan. Gateway diganti **TiketPay Sandbox** yang memakai jalur webhook HMAC yang sama dengan gateway asli. Mekanisme stok, kedaluwarsa, idempotensi callback, dan check-in atomik dibuat konkret. Fitur yang ditunda (email, reset password) ditandai jelas. |

**Yang dipilih: Opsi C.** Konsep v1 sudah benar. Yang perlu diperbaiki adalah kelayakan implementasi dan ketegasan aturan bisnisnya. Hasilnya:

| Dokumen | Isi |
|---|---|
| [PRD/PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf](PRD/PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf) | PRD v1 dari soal (68 FR, 13 tabel) |
| [PRD/PRD_TIKETIN_v2.md](PRD/PRD_TIKETIN_v2.md) | **PRD baru**: perbandingan konsep, tabel perubahan v1→v2, status tiap FR, aturan bisnis konkret, kriteria uji |
| [tiketin/database/db_tiketin.sql](tiketin/database/db_tiketin.sql) | DDL MySQL 13 tabel (artefak "ERD final & SQL DDL" yang diminta PRD v1 §19) |

---

## 2. Gambaran Aplikasi

Empat role sesuai gambar alur referensi:

| Role | Yang bisa dilakukan | Halaman awal |
|---|---|---|
| **Customer** | Cari event, pesan tiket, bayar, unduh e-ticket PDF, lihat riwayat | `/customer` |
| **Event Organizer** | CRUD event & kategori tiket miliknya, ajukan publikasi, tugaskan petugas, lihat peserta & laporan event sendiri | `/manage` |
| **Super Admin** | Semua fitur organizer untuk semua event, setujui publikasi, verifikasi transfer manual, refund, kelola pengguna/kategori, audit log | `/manage` |
| **Ticket Officer** | Pilih acara yang ditugaskan, scan QR (kamera / input manual / scanner USB), lihat riwayat check-in | `/officer` |

Alur utama (gambar referensi 2, langkah 1–6):

```
1 Cari Event → 2 Pilih Tiket → 3 Checkout ─┐   stok direservasi 15 menit (reserved_qty += n)
                                           ▼
4 Pembayaran (TiketPay) ──webhook HMAC──▶ 5 Verifikasi ──▶ 6 E-Ticket + QR (reserved → sold)
                                           │ tidak dibayar 15 menit
                                           └──▶ expired, stok dilepas
Di lokasi: Officer scan QR → VALID (tiket jadi Used) / DITOLAK (sudah dipakai, acara lain, palsu, belum lunas, bukan hari-H)
```

### Arsitektur (MVC + Service Layer)

```
Browser ─▶ Routes ─▶ Filters ─────────────────────▶ Controller (tipis) ─▶ Service (logika bisnis) ─▶ Model ─▶ DB
                     • csrf (kecuali webhooks/*)                         • BookingService
                     • auth:role1,role2 (RBAC)                            • PaymentService
                     • guest                                              • TicketService / QRCodeService
                     • expire  (lepas booking lewat batas)                • CheckInService
                     • secureheaders                                      • ReportService
Gateway ─▶ POST /webhooks/payment ─▶ WebhookController ─▶ PaymentService::handleNotification()
```

Logika transaksi sengaja ditempatkan di `app/Services` (PRD v1 §18: *"Hindari menempatkan seluruh business logic di Controller"*). Dengan begitu simulator gateway dan webhook asli memanggil **fungsi yang sama**.

---

## 3. Tahapan Pengerjaan

| No | Tahap | Hasil | Lokasi |
|---|---|---|---|
| 1 | Analisis PRD v1 & perbandingan konsep | PRD v2 | `PRD/PRD_TIKETIN_v2.md` |
| 2 | Setup CI4 4.7.6 + Dompdf + php-qrcode + translations (id) | Proyek & konfigurasi | `tiketin/`, `app/Config/Tiketin.php` |
| 3 | Migration 13 tabel + DDL MySQL | Skema dengan FK, unique, index, CHECK enum | `app/Database/Migrations/`, `database/db_tiketin.sql` |
| 4 | Seeder | 4 role, 10 akun, 5 kategori, 10 event, 86 booking, 170 e-ticket, check-in | `app/Database/Seeds/` |
| 5 | Model | Query ringkasan stok, scope per role | `app/Models/` (12 model) |
| 6 | Service layer | Booking, pembayaran/webhook, e-ticket, QR, check-in, laporan | `app/Services/` |
| 7 | Filter & Routes | RBAC, guest, lazy-expiry, CSRF | `app/Filters/`, `app/Config/Routes.php` (62 route) |
| 8 | Controller | Publik, Customer, Manage (admin+organizer), Admin, Officer, Sandbox, Webhook | `app/Controllers/` |
| 9 | View | Design system + 51 view | `public/assets/css/tiketin.css`, `app/Views/` |
| 10 | Pengujian | curl (logika & keamanan) + Chrome headless (UI) | §6, `screenshots/` |

---

## 4. Struktur Database

```
roles 1─N users 1─N events N─1 event_categories
                     │ 1─N ticket_categories ─────────┐ quota, reserved_qty, sold_qty
                     │ 1─N event_officers N─1 users    │
users 1─N bookings N─1 events                         │
bookings 1─N booking_items N─1 ticket_categories ◀─────┘ (snapshot nama & harga)
booking_items 1─N e_tickets 1─N check_ins N─1 users (officer)
bookings 1─N payments 1─N payment_logs
users 1─N activity_logs
```

| Keputusan desain | Alasan |
|---|---|
| `reserved_qty` terpisah dari `sold_qty` | Tiket yang sedang menunggu pembayaran tidak bisa dibeli orang lain, tetapi bisa dilepas lagi saat kedaluwarsa. `available = quota − reserved − sold` (PRD §8.4). |
| `booking_items.unit_price` & `ticket_name` (snapshot) | Perubahan harga setelah transaksi tidak mengubah tagihan lama. |
| `booking_items.attendees` (JSON) | Nama peserta diisi saat checkout, tetapi e-ticket baru dibuat setelah lunas. |
| `e_tickets.qr_token` = 40 hex acak (160-bit), unik | QR tidak bisa ditebak dari nomor urut (PRD §11.4). |
| `check_ins.e_ticket_id` nullable + `status` success/rejected | Scan QR palsu/ganda tetap tercatat sebagai bukti audit. |
| `payment_logs` mencatat **semua** callback | Callback palsu, nominal salah, dan duplikat bisa ditelusuri. |
| `events.deleted_at` (soft delete) + RESTRICT | Event yang sudah punya transaksi tidak bisa dihapus permanen. |
| ENUM status | Di SQLite menjadi `CHECK(status IN (...))`, jadi nilai di luar daftar ditolak database. |

---

## 5. Implementasi Inti

### 5.1 Reservasi stok atomik (anti-overselling), [BookingService.php](tiketin/app/Services/BookingService.php)

```php
$this->db->query(
    "UPDATE ticket_categories SET reserved_qty = reserved_qty + ?, updated_at = ?
     WHERE id = ? AND status = 'active' AND (quota - reserved_qty - sold_qty) >= ?",
    [$it['qty'], $now, $it['ticket']['id'], $it['qty']],
);
if ($this->db->affectedRows() !== 1) {
    throw new BusinessException("Maaf, tiket {$it['ticket']['ticket_name']} baru saja habis.");
}
```
Pengecekan sisa stok ada **di dalam WHERE**. Jika dua customer berebut tiket terakhir, hanya satu UPDATE yang memenuhi syarat. Semua langkah booking berada dalam satu transaksi database.

### 5.2 Webhook pembayaran, [PaymentService.php](tiketin/app/Services/PaymentService.php)

```
X-Tiketin-Signature = HMAC-SHA256("event_id|reference|status|amount", webhookSecret)
payload lengkap? → signature valid (hash_equals)? → event_id belum diproses (idempoten)?
→ referensi ada? → nominal sama? → UPDATE … WHERE payment_status='pending' → catat payment_logs
```
`markPaid()` menjalankan dalam satu transaksi: payment paid → booking paid → `reserved → sold` → e-ticket terbit.

### 5.3 Check-in atomik, [CheckInService.php](tiketin/app/Services/CheckInService.php)

Urutan pemeriksaan: **QR dikenal → acara yang benar → booking lunas → tiket tidak dibatalkan → belum dipakai → hari-H**, lalu:
```php
UPDATE e_tickets SET status = 'used', used_at = ? WHERE id = ? AND status = 'valid'
```
Dua petugas yang memindai tiket yang sama bersamaan hanya menghasilkan satu check-in sukses.

### Pengembangan tambahan (di luar PRD v1)

- **Alur persetujuan event** `draft → review → published → archived`. Event wajib punya kategori tiket aktif sebelum diajukan.
- **Acara gratis** langsung lunas tanpa gateway. Biaya layanan Rp0.
- **Verifikasi transfer manual & refund** oleh admin. Refund ditolak bila ada tiket yang sudah check-in.
- **Lazy expiry**: filter `expire` melepas booking kedaluwarsa sebelum setiap request, ditambah `php spark tiketin:expire` untuk cron.
- **Scanner tiga mode**: kamera ponsel (html5-qrcode), ketik kode `TX-XXXXXXXX`, atau scanner barcode USB.
- **Laporan Excel asli (.xlsx)** dengan writer ringan berbasis `ZipArchive` ([SimpleXlsx.php](tiketin/app/Libraries/SimpleXlsx.php)), tanpa `ext-gd`.
- **Pencegahan IDOR**: data milik user/organizer lain dijawab 404.
- Pesan validasi **bahasa Indonesia** dengan label field yang manusiawi.

---

## 6. Struktur Folder

```
KuisMinggu14/
├── Readme.md
├── .vs/tasks.vs.json                     # menu "Jalankan" di Visual Studio
├── PRD/
│   ├── PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf   # PRD v1 (soal)
│   └── PRD_TIKETIN_v2.md                       # PRD baru (dipakai)
├── screenshots/                          # 45 bukti pengujian
└── tiketin/
    ├── jalankan.bat                      # composer install + migrate + seed + serve
    ├── database/db_tiketin.sql           # DDL MySQL 13 tabel
    ├── public/assets/css/tiketin.css     # design system
    ├── public/uploads/posters/           # poster (nama acak, .htaccess blok skrip)
    └── app/
        ├── Config/  Routes.php · Filters.php · Tiketin.php (timeout, biaya, secret, metode bayar)
        ├── Controllers/
        │   ├── Home · EventController · AuthController · ProfileController
        │   ├── Customer/   Dashboard · Booking · Payment · Ticket
        │   ├── Manage/     Dashboard · Event · TicketCategory · Booking · Report
        │   ├── Admin/      User · Category · Log
        │   └── OfficerController · SandboxGatewayController · WebhookController
        ├── Services/   BookingService · PaymentService · TicketService · QRCodeService · CheckInService · ReportService
        ├── Models/     12 model (User, Event, TicketCategory, Booking, Payment, ETicket, ...)
        ├── Filters/    AuthFilter (RBAC) · GuestFilter · ExpireBookings
        ├── Commands/   ExpireBookings (php spark tiketin:expire)
        ├── Libraries/  SimpleXlsx
        ├── Database/   Migrations (4 file, 13 tabel) · Seeds (User, Event, Transaction)
        └── Views/      public · auth · customer · sandbox · manage · admin · officer · pdf · layouts · partials
```

---

## 7. Cara Menjalankan

**Prasyarat:** PHP 8.2+ di `PATH` (extension `intl`, `mbstring`, `sqlite3`, `fileinfo`, `zip`), Composer.

**Visual Studio:** File → Open → Folder → `KuisMinggu14`, klik kanan → **1. Jalankan TIKETIN (localhost:8080)**.
**Terminal:**
```bash
cd tiketin
jalankan.bat            # Windows, atau:
composer install && php spark migrate --all && php spark db:seed DatabaseSeeder && php spark serve
```
Buka `http://localhost:8080`. Task lain: **2. Reset Database**, **3. Lepas Booking Kedaluwarsa**, **4. Lihat Daftar Route**.

### Akun Demo

| Role | Email | Password | Catatan |
|---|---|---|---|
| Customer | `agil@tiketin.test` | `customer123` | Punya tiket workshop hari ini (belum check-in), tiket VIP Music Fest, 1 booking pending |
| Super Admin | `admin@tiketin.test` | `admin123` | 1 event menunggu persetujuan |
| Event Organizer | `organizer@tiketin.test` | `organizer123` | Nusantara Creative Events (6 event) |
| Event Organizer | `kodekita@tiketin.test` | `organizer123` | Komunitas KodeKita (workshop hari ini) |
| Ticket Officer | `officer@tiketin.test` | `officer123` | Ditugaskan di workshop hari ini, Music Fest, Tech Conference |

Customer lain: `siti@`, `budi@`, `rina@`, `andi@tiketin.test` (password `customer123`). Halaman login punya tombol pengisi akun demo.

> Tanggal event di seeder **relatif terhadap hari ini**, sehingga selalu ada acara yang berlangsung hari ini (demo check-in) dan acara yang sudah lewat (laporan kehadiran).

### Memakai MySQL (XAMPP)

Pilih salah satu: jalankan `tiketin/database/db_tiketin.sql` di phpMyAdmin, **atau** buat database kosong `db_tiketin` lalu `php spark migrate --all && php spark db:seed DatabaseSeeder` (disarankan, karena data contoh ikut terisi). Aktifkan `extension=mysqli` di `php.ini` dan buka komentar blok `database.default.*` di `tiketin/.env`.

---

## 8. Hasil Pengujian

Diuji pada CodeIgniter 4.7.6 + PHP 8.5 + SQLite. Screenshot diambil otomatis dari aplikasi yang berjalan memakai Google Chrome *headless*. Bilah di atas setiap gambar menampilkan URL yang dibuka dan status HTTP. Klik thumbnail untuk ukuran penuh.

### 8.1 Pengujian logika & keamanan (curl)

| No | Skenario | Hasil |
|---|---|---|
| 1 | Booking 2 tiket VIP Music Fest | `reserved_qty` 0 → **2**, booking `pending`, total Rp1.000.000 + Rp5.000 = **Rp1.005.000** |
| 2 | Bayar lewat TiketPay Sandbox | booking `paid`, stok `reserved 2 → 0`, `sold 8 → 10`, **2 e-ticket** terbit atas nama "Agil Lukman", "Teman Agil" |
| 3 | Webhook tanpa signature | **401** `rejected: signature tidak valid` |
| 4 | Webhook signature dengan kunci salah | **401** |
| 5 | Webhook signature benar, nominal Rp1 | **422** `rejected: nominal tidak sesuai` |
| 6 | Webhook valid dikirim **dua kali** (event_id sama) | ke-1: **200** `pembayaran sudah diproses sebelumnya`, ke-2: **200** `ignored: notifikasi duplikat (idempoten)`. Jumlah e-ticket tetap **2** |
| 7 | Booking tidak dibayar melewati batas | Setelah 1 request berikutnya: `expired`, `reserved_qty` 2 → **0** |
| 8 | Checkout kategori yang habis / ditutup | Dialihkan ke halaman event dengan pesan error |
| 9 | Organizer KodeKita membuka `/manage/events/{event Nadia}/edit` | **404** |
| 10 | Siti membuka booking & PDF tiket milik Agil | **404** / **404** |
| 11 | Upload `evil.php.png` (bukan gambar) sebagai poster | Ditolak: "Poster bukan berkas gambar diunggah yang valid." |
| 12 | Hapus event yang sudah punya transaksi | Ditolak, disarankan "Arsipkan" |
| 13 | Konsistensi stok seluruh 17 kategori tiket | `sold_qty` = Σ qty booking lunas, **0 selisih** |
| 14 | QR pada PDF e-ticket didekode (OpenCV) | Hasil decode **sama persis** dengan `qr_token` di database |

### 8.2 Alur Customer

| No | Skenario | Hasil | Screenshot |
|---|---|---|---|
| 1 | Beranda | Hero, pencarian, 5 kategori, event populer & terbaru dari database, cara beli 6 langkah | <a href="screenshots/01-beranda.png"><img src="screenshots/01-beranda.png" width="200"></a> |
| 2 | Katalog + filter kategori | Hanya event Seminar & Workshop yang tayang dan belum lewat | <a href="screenshots/02-katalog-filter-kategori.png"><img src="screenshots/02-katalog-filter-kategori.png" width="200"></a> |
| 3 | Detail event & pilih tiket | Early Bird **Habis terjual** (40/40), VIP ×2 → total Rp1.000.000 | <a href="screenshots/03-detail-event-pilih-tiket-earlybird-habis.png"><img src="screenshots/03-detail-event-pilih-tiket-earlybird-habis.png" width="200"></a> |
| 4 | Tamu klik "Masuk & Pesan" | Diarahkan ke `/login` | <a href="screenshots/04-tamu-pesan-diarahkan-login.png"><img src="screenshots/04-tamu-pesan-diarahkan-login.png" width="200"></a> |
| 5 | Setelah login | Langsung kembali ke checkout dengan pilihan tiket utuh | <a href="screenshots/05-login-kembali-ke-checkout.png"><img src="screenshots/05-login-kembali-ke-checkout.png" width="200"></a> |
| 6 | Buat pesanan | Booking pending, hitung mundur 15 menit, pilihan VA/QRIS/e-wallet/transfer | <a href="screenshots/06-booking-dibuat-pilih-metode-bayar.png"><img src="screenshots/06-booking-dibuat-pilih-metode-bayar.png" width="200"></a> |
| 7 | Halaman TiketPay Sandbox | Nomor VA, tagihan, sisa waktu | <a href="screenshots/07-payment-gateway-sandbox-va.png"><img src="screenshots/07-payment-gateway-sandbox-va.png" width="200"></a> |
| 8 | Bayar berhasil | Status Lunas, e-ticket terbit, riwayat pembayaran | <a href="screenshots/08-pembayaran-berhasil-eticket-terbit.png"><img src="screenshots/08-pembayaran-berhasil-eticket-terbit.png" width="200"></a> |
| 9 | Tiket Saya | Kartu e-ticket dengan QR, tiket terpakai diberi tanda | <a href="screenshots/09-tiket-saya-qr.png"><img src="screenshots/09-tiket-saya-qr.png" width="200"></a> |
| 10 | Detail e-ticket | QR besar + nomor tiket & booking | <a href="screenshots/10-detail-eticket-qr.png"><img src="screenshots/10-detail-eticket-qr.png" width="200"></a> |
| 11 | E-ticket PDF (Dompdf) | QR vektor, data acara & peserta | <a href="screenshots/16-eticket-pdf.png"><img src="screenshots/16-eticket-pdf.png" width="200"></a> |
| 12 | Dashboard customer | Tiket aktif, menunggu bayar, total belanja, acara mendatang | <a href="screenshots/11-dashboard-customer.png"><img src="screenshots/11-dashboard-customer.png" width="200"></a> |
| 13 | Riwayat pesanan | Status lunas / pending / expired | <a href="screenshots/12-riwayat-pesanan.png"><img src="screenshots/12-riwayat-pesanan.png" width="200"></a> |
| 14 | Customer membuka `/manage` | Ditolak: "Akses ditolak: halaman tersebut khusus Super Admin / Event Organizer." | <a href="screenshots/13-customer-akses-panel-ditolak.png"><img src="screenshots/13-customer-akses-panel-ditolak.png" width="200"></a> |
| 15 | Registrasi tidak valid | Pesan per-field bahasa Indonesia (email terdaftar, HP, password) | <a href="screenshots/14-register-validasi-gagal.png"><img src="screenshots/14-register-validasi-gagal.png" width="200"></a> |
| 16 | Siti membuka booking Agil | **404**, IDOR dicegah | <a href="screenshots/15-customer-buka-booking-orang-lain-404.png"><img src="screenshots/15-customer-buka-booking-orang-lain-404.png" width="200"></a> |

### 8.3 Super Admin & Organizer

| No | Skenario | Hasil | Screenshot |
|---|---|---|---|
| 17 | Dashboard admin | Statistik, grafik 14 hari (pendapatan + transaksi), komposisi kategori, transaksi terbaru, event terpopuler, 1 event menunggu review | <a href="screenshots/20-dashboard-admin.png"><img src="screenshots/20-dashboard-admin.png" width="200"></a> |
| 18 | Kelola event | Semua event, filter status, progres penjualan | <a href="screenshots/21-kelola-event-admin.png"><img src="screenshots/21-kelola-event-admin.png" width="200"></a> |
| 19 | Detail event | Kategori tiket: terjual / reservasi / sisa, periode jual, petugas, pemesanan | <a href="screenshots/22-detail-event-kategori-tiket-stok.png"><img src="screenshots/22-detail-event-kategori-tiket-stok.png" width="200"></a> |
| 20 | Edit kategori tiket | Modal harga, kuota, maks/pesanan, periode | <a href="screenshots/23-edit-kategori-tiket-modal.png"><img src="screenshots/23-edit-kategori-tiket-modal.png" width="200"></a> |
| 21 | Form event tidak valid | Pesan per-field | <a href="screenshots/24-form-event-validasi-gagal.png"><img src="screenshots/24-form-event-validasi-gagal.png" width="200"></a> |
| 22 | Event diajukan organizer | Tombol **Setujui & Publikasikan / Kembalikan** | <a href="screenshots/25-event-review-menunggu-persetujuan.png"><img src="screenshots/25-event-review-menunggu-persetujuan.png" width="200"></a> |
| 23 | Admin menyetujui | Status **Tayang**, muncul di katalog | <a href="screenshots/26-event-disetujui-dipublikasikan.png"><img src="screenshots/26-event-disetujui-dipublikasikan.png" width="200"></a> |
| 24 | Data pemesanan | Filter status & pencarian | <a href="screenshots/27-data-pemesanan.png"><img src="screenshots/27-data-pemesanan.png" width="200"></a> |
| 25 | Data pembayaran | Semua percobaan bayar + metode | <a href="screenshots/28-data-pembayaran.png"><img src="screenshots/28-data-pembayaran.png" width="200"></a> |
| 26 | Detail booking (admin) | Snapshot harga, e-ticket, log callback, tombol refund | <a href="screenshots/29-detail-booking-log-callback.png"><img src="screenshots/29-detail-booking-log-callback.png" width="200"></a> |
| 27 | Menu laporan | 6 laporan (FR-061 – FR-067) | <a href="screenshots/30-menu-laporan.png"><img src="screenshots/30-menu-laporan.png" width="200"></a> |
| 28 | Laporan penjualan per acara | Filter periode/event, total, unduh PDF/Excel | <a href="screenshots/31-laporan-penjualan-per-acara.png"><img src="screenshots/31-laporan-penjualan-per-acara.png" width="200"></a> |
| 29 | Laporan PDF | Hasil unduhan Dompdf | <a href="screenshots/42-laporan-penjualan-pdf.png"><img src="screenshots/42-laporan-penjualan-pdf.png" width="200"></a> |
| 30 | Laporan kehadiran | Tiket terbit vs hadir per acara | <a href="screenshots/32-laporan-kehadiran.png"><img src="screenshots/32-laporan-kehadiran.png" width="200"></a> |
| 31 | Kelola pengguna & role | Filter role, aktif/nonaktif | <a href="screenshots/33-kelola-pengguna-role.png"><img src="screenshots/33-kelola-pengguna-role.png" width="200"></a> |
| 32 | Kategori event | 5 jenis tiket PRD, ikon & warna | <a href="screenshots/34-kategori-event.png"><img src="screenshots/34-kategori-event.png" width="200"></a> |
| 33 | Log callback pembayaran | Callback valid & **callback palsu yang ditolak** | <a href="screenshots/35-log-callback-pembayaran.png"><img src="screenshots/35-log-callback-pembayaran.png" width="200"></a> |
| 34 | Audit log | Login, booking, pembayaran, check-in, perubahan event | <a href="screenshots/36-audit-log.png"><img src="screenshots/36-audit-log.png" width="200"></a> |
| 35 | Dashboard organizer | Angka hanya dari event milik KodeKita | <a href="screenshots/37-dashboard-organizer-terbatas.png"><img src="screenshots/37-dashboard-organizer-terbatas.png" width="200"></a> |
| 36 | Organizer membuka event organizer lain | **404** | <a href="screenshots/38-organizer-buka-event-orang-lain-404.png"><img src="screenshots/38-organizer-buka-event-orang-lain-404.png" width="200"></a> |
| 37 | Peserta & kehadiran | Daftar peserta, status, waktu check-in, ekspor | <a href="screenshots/39-peserta-dan-kehadiran.png"><img src="screenshots/39-peserta-dan-kehadiran.png" width="200"></a> |

### 8.4 Ticket Officer (validasi di lokasi)

| No | Skenario | Hasil | Screenshot |
|---|---|---|---|
| 38 | Pilih acara | Hanya acara yang ditugaskan, acara hari ini disorot | <a href="screenshots/50-officer-pilih-acara.png"><img src="screenshots/50-officer-pilih-acara.png" width="200"></a> |
| 39 | Scan tiket Agil (valid) | **TIKET VALID**, hadir bertambah | <a href="screenshots/51-scan-qr-valid-checkin-berhasil.png"><img src="screenshots/51-scan-qr-valid-checkin-berhasil.png" width="200"></a> |
| 40 | Scan ulang tiket yang sama | **DITOLAK**: "Tiket SUDAH DIGUNAKAN pada …" | <a href="screenshots/52-scan-ulang-ditolak-sudah-digunakan.png"><img src="screenshots/52-scan-ulang-ditolak-sudah-digunakan.png" width="200"></a> |
| 41 | Scan tiket Music Fest di pintu workshop | **DITOLAK**: "Tiket ini untuk acara lain" | <a href="screenshots/53-scan-tiket-acara-lain-ditolak.png"><img src="screenshots/53-scan-tiket-acara-lain-ditolak.png" width="200"></a> |
| 42 | Scan QR palsu | **DITOLAK**: "QR Code tidak dikenal", tetap tercatat di riwayat | <a href="screenshots/54-scan-qr-palsu-ditolak.png"><img src="screenshots/54-scan-qr-palsu-ditolak.png" width="200"></a> |
| 43 | Officer membuka acara yang tidak ditugaskan | **404** | <a href="screenshots/55-officer-acara-tidak-ditugaskan-404.png"><img src="screenshots/55-officer-acara-tidak-ditugaskan-404.png" width="200"></a> |

### 8.5 Tampilan Mobile

<a href="screenshots/40-mobile-beranda.png"><img src="screenshots/40-mobile-beranda.png" width="220"></a>
<a href="screenshots/41-mobile-eticket.png"><img src="screenshots/41-mobile-eticket.png" width="220"></a>

---

## 9. Kesimpulan

TIKETIN memenuhi syarat soal: aplikasi web client-server dengan CodeIgniter 4 dan MySQL, mengelola lima jenis tiket, dan menyediakan alur lengkap customer (cari → pesan → bayar → e-ticket) serta dashboard pengelola (acara, kategori tiket, transaksi, pengguna, pembayaran, laporan). PRD v2 dipilih karena mempertahankan konsep v1 yang sudah sesuai referensi, sambil membuat setiap kebutuhan **dapat diuji**. Risiko utama sistem tiket (overselling, callback palsu/ganda, tiket dipakai dua kali, akses data orang lain) ditangani di level database dan service, lalu dibuktikan lewat pengujian di §8.
