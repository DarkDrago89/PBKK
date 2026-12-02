# PRD v2: TIKETIN, Online Ticket Booking & Management System

| Atribut | Keterangan |
|---|---|
| Nama produk | **TIKETIN**: aplikasi web pemesanan & manajemen tiket acara |
| Versi PRD | **2.0** (revisi dari `PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf` v1.0) |
| Tanggal | 2 Desember 2026 |
| Status | **Disetujui untuk implementasi** (dipakai sebagai acuan folder `tiketin/`) |
| Stack | CodeIgniter 4.7 · PHP 8.2+ · MySQL 8 / MariaDB (SQLite untuk pengembangan lokal) · Bootstrap 5.3 |

---

## 0. Keputusan Konsep: Mengapa PRD v2?

Soal memperbolehkan konsep lain selama tetap memenuhi syarat (aplikasi tiket berbasis web, CodeIgniter 4, MySQL, lima jenis tiket, dashboard pengelola). Sebelum menulis kode, tiga opsi dibandingkan:

| Kriteria | **A. PRD v1 apa adanya** | **B. Konsep lain** (mis. "TIKETIN Kampus": hanya acara kampus, login SSO, tanpa pembayaran) | **C. PRD v2: TIKETIN v1 + penyesuaian implementasi** ✅ |
|---|---|---|---|
| Memenuhi syarat soal (5 jenis tiket, pengelolaan acara, transaksi, pembayaran, laporan) | ✅ | ⚠️ Pembayaran & jenis tiket konser/festival hilang | ✅ |
| Sesuai 3 gambar referensi (alur Customer 1–6, 4 role, validasi QR di lokasi) | ✅ | ❌ Alur berbeda | ✅ |
| Bisa dijalankan & diuji di laptop tanpa kredensial pihak ketiga | ❌ Butuh akun payment gateway, SMTP, server HTTPS | ✅ | ✅ Gateway sandbox internal |
| Bisa jalan tanpa ekstensi PHP tambahan (`gd`, `mysqli`) | ❌ PhpSpreadsheet & PHP QR Code klasik butuh `gd` | ✅ | ✅ QR berbasis SVG, writer XLSX ringan |
| Risiko keamanan (overselling, callback palsu, tiket ganda) dibahas | ⚠️ Disebut, belum ada mekanisme konkret | ❌ Sebagian tidak relevan | ✅ Mekanisme konkret + diuji |
| Usaha implementasi untuk 1 orang | Tinggi | Rendah | Sedang |

**Keputusan: Opsi C.** Konsep TIKETIN di PRD v1 sudah tepat dan sejalan dengan gambar referensi. Masalahnya bukan konsep, melainkan bagian yang **tidak dapat dibuktikan** dalam lingkungan praktikum (gateway sungguhan, email, dependensi `gd`) dan aturan bisnis yang masih abstrak. Konsep lain (B) justru menghilangkan fitur yang diminta soal. PRD v2 mempertahankan seluruh ruang lingkup v1, lalu:

1. Mengganti integrasi payment gateway sungguhan dengan **TiketPay Sandbox**. Simulator ini memakai **jalur kode yang sama** dengan webhook asli (signature HMAC, cek nominal, idempotensi), sehingga dapat diganti ke Midtrans/Xendit tanpa mengubah logika bisnis.
2. Menetapkan **mekanisme konkret** untuk stok, kedaluwarsa, callback, dan check-in (bagian 6).
3. Menambahkan **alur persetujuan event** (draft → review → published) dan **refund manual** yang di v1 hanya disebut sekilas.
4. Menandai fitur v1 yang **dipindah ke rilis berikutnya** (email, lupa password) secara eksplisit, bukan diam-diam dihilangkan.

### Ringkasan perubahan v1 → v2

| Area | PRD v1 | PRD v2 | Alasan |
|---|---|---|---|
| Payment gateway | Integrasi API pihak ketiga | **TiketPay Sandbox** internal + endpoint `POST /webhooks/payment` ber-HMAC | Dapat diuji tanpa akun merchant; jalur webhook tetap nyata |
| Status event | `status` (tidak dirinci) | `draft → review → published → archived` + persetujuan admin | PRD v1 §5.1 menyebut persetujuan tetapi tidak mendefinisikan status |
| Data peserta | `e_tickets.attendee_name` diisi saat terbit | `booking_items.attendees` (JSON) menyimpan data peserta sebelum bayar | E-ticket baru terbit setelah lunas, tetapi nama peserta diisi saat checkout |
| Acara gratis | Tidak dibahas | Total Rp0 → langsung lunas & tiket terbit tanpa gateway | Kegiatan pendidikan/komunitas sering gratis |
| Kedaluwarsa booking | "Membatalkan booking kedaluwarsa" | Lazy expiry (filter tiap request) **+** `php spark tiketin:expire` (cron) | Stok akurat walau cron tidak berjalan |
| QR Code | "PHP QR Code Library" | `chillerlan/php-qrcode` (SVG, tanpa `gd`) | Kompatibel di semua instalasi PHP |
| Excel | PhpSpreadsheet | Writer `.xlsx` minimal (`ZipArchive`) | PhpSpreadsheet mewajibkan `ext-gd` |
| Email e-ticket (FR-050) | Medium | **Ditunda ke v2.1** | Butuh SMTP; e-ticket tetap bisa diunduh PDF |
| Lupa password (FR-004) | Medium | **Ditunda ke v2.1** | Butuh pengiriman email |
| `check_ins` | Hanya scan sukses | Semua scan dicatat (`success`/`rejected` + alasan) | Audit percobaan pemakaian tiket ganda/palsu |

---

## 1. Ringkasan Produk

Pemesanan tiket konvensional memiliki kendala transaksi manual, informasi ketersediaan terbatas, data pemesanan sulit dikelola, dan validasi tiket lambat. **TIKETIN** adalah platform web tempat customer mencari acara, memilih tiket, membayar, dan menerima e-ticket ber-QR, sementara pengelola mendapat dashboard untuk acara, kategori tiket, transaksi, pengguna, pembayaran, peserta, dan laporan.

**Jenis tiket versi awal** (kategori acara bawaan): Seminar & Workshop · Konser & Pertunjukan · Pendidikan · Festival & Pameran · Komunitas. Admin dapat menambah kategori baru.

**Visi:** platform tiket digital yang mudah, aman, transparan, dan efisien bagi penyelenggara maupun pelanggan.

### Tujuan & KPI

| Tujuan | Indikator | Target |
|---|---|---|
| Transaksi online yang andal | Booking lunas / booking dibuat (di luar yang dibatalkan customer) | ≥ 95% |
| Stok akurat | Selisih `sold_qty` vs jumlah item booking lunas | **0** (diverifikasi otomatis, lihat §10) |
| E-ticket cepat | Waktu dari notifikasi lunas ke e-ticket terbit | ≤ 1 menit (sinkron, dalam transaksi yang sama) |
| Validasi cepat di pintu masuk | Waktu respons `POST /officer/scan` | ≤ 3 detik |
| Tidak ada tiket ganda | Tiket yang lolos check-in > 1 kali | **0** |

---

## 2. Role & Hak Akses

| Fitur | Super Admin | Event Organizer | Ticket Officer | Customer |
|---|:---:|:---:|:---:|:---:|
| Katalog & detail event | ✅ | ✅ | ✅ | ✅ (juga tamu) |
| Pesan, bayar, unduh e-ticket | – | – | – | ✅ milik sendiri |
| Dashboard statistik | ✅ semua | ✅ event sendiri | ringkasan check-in | ✅ pribadi |
| Kelola event & kategori tiket | ✅ semua | ✅ event sendiri* | – | – |
| Publikasi event | ✅ langsung / setujui | ajukan review | – | – |
| Tugaskan ticket officer | ✅ | ✅ event sendiri | – | – |
| Data booking & pembayaran | ✅ semua | ✅ event sendiri | – | riwayat sendiri |
| Verifikasi transfer manual & refund | ✅ | – | – | – |
| Scan QR / check-in | ✅ semua event | ✅ event sendiri | ✅ event yang ditugaskan | – |
| Laporan PDF / Excel | ✅ semua | ✅ event sendiri | – | – |
| Kelola pengguna, kategori acara, audit log | ✅ | – | – | – |

\* Akses ke data milik organizer lain dijawab **404** (bukan 403) agar keberadaan data tidak bocor (pencegahan IDOR).
Registrasi publik hanya membuat akun **Customer**. Akun Organizer & Officer dibuat oleh Admin.

---

## 3. Kebutuhan Fungsional

Status: ✅ diimplementasikan · 🔁 diimplementasikan dengan penyesuaian · ⏭️ ditunda (v2.1)

### 3.1 Authentication & Authorization
| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| FR-001 | Registrasi akun customer | High | ✅ |
| FR-002 | Login email + password | High | ✅ (session di-regenerate saat login) |
| FR-003 | Logout | High | ✅ (POST + CSRF) |
| FR-004 | Lupa & reset password | Medium | ⏭️ butuh email; admin dapat reset password lewat Kelola Pengguna |
| FR-005 | Admin mengelola akun | High | ✅ |
| FR-006 | RBAC | High | ✅ filter `auth:role1,role2` |
| FR-007 | Aktif/nonaktifkan akun | Medium | ✅ berlaku di request berikutnya (sesi aktif ikut diputus) |

### 3.2 Event Management
| ID | Kebutuhan | Status |
|---|---|---|
| FR-008–010 | Tambah, ubah, hapus/arsipkan event | ✅ hapus hanya jika belum ada transaksi; selain itu arsipkan (soft delete) |
| FR-011 | Upload poster | ✅ JPG/PNG/WEBP ≤ 2 MB, validasi MIME asli, nama acak; tanpa poster → "poster art" otomatis |
| FR-012–014 | Kategori, jadwal, lokasi | ✅ validasi jam selesai > jam mulai, tanggal tidak lampau |
| FR-015 | Status publikasi | 🔁 `draft → review → published → archived`; event wajib punya ≥1 kategori tiket aktif sebelum diajukan |
| FR-016–017 | Katalog + pencarian & filter | ✅ kata kunci, kategori, kota, bulan, gratis, urutan (tanggal/populer/termurah) |

### 3.3 Ticket Management
| ID | Kebutuhan | Status |
|---|---|---|
| FR-018–022 | Kategori tiket, harga, kuota, periode jual, maks. per pesanan | ✅ penjualan wajib ditutup paling lambat saat acara dimulai |
| FR-023 | Sisa tiket | ✅ `available = quota − reserved_qty − sold_qty` |
| FR-024 | Stop jual saat habis | ✅ label "Habis terjual", tombol nonaktif, ditolak juga di server |
| FR-025 | Aktif/nonaktif kategori | ✅ kuota tidak bisa diturunkan di bawah `reserved + sold` |

### 3.4 Booking
| ID | Kebutuhan | Status |
|---|---|---|
| FR-026–030 | Detail event, pilih kategori & jumlah, total otomatis, data pemesan & peserta | ✅ 1 tiket = 1 peserta |
| FR-031 | Kode booking unik | ✅ `TKN-YYMMDD-XXXXXX` |
| FR-032 | Simpan booking + **reservasi stok** | ✅ atomik (§6.1) |
| FR-033–034 | Batas bayar & batal otomatis | ✅ 15 menit (konfigurasi), lazy expiry + command |
| FR-035 | Riwayat booking | ✅ filter status |
| – (baru) | Customer membatalkan booking pending | ✅ stok dikembalikan |
| – (baru) | Acara gratis | ✅ langsung lunas |

### 3.5 Payment
| ID | Kebutuhan | Status |
|---|---|---|
| FR-036–037 | Ringkasan tagihan, buat transaksi | ✅ VA BCA/BNI, QRIS, GoPay, OVO, Transfer manual |
| FR-038 | Integrasi payment gateway | 🔁 **TiketPay Sandbox** (§6.3) |
| FR-039–041 | Terima & validasi notifikasi, ubah status otomatis | ✅ HMAC-SHA256, nominal, transisi sah, idempotensi |
| FR-042 | Histori pembayaran | ✅ satu booking boleh beberapa percobaan; hanya satu yang bisa lunas |
| FR-043 | Pembayaran gagal/kedaluwarsa | ✅ |
| FR-044 | Bukti transaksi | ✅ halaman booking + PDF e-ticket |
| – (baru) | Verifikasi transfer manual & refund oleh admin | ✅ |

### 3.6 E-Ticket & 3.7 QR Validation
| ID | Kebutuhan | Status |
|---|---|---|
| FR-045–048, 051 | Terbit setelah lunas, kode unik, QR per tiket, tampil di akun, info acara | ✅ |
| FR-049 | PDF | ✅ Dompdf, QR vektor |
| FR-050 | Kirim email | ⏭️ v2.1 |
| FR-052–059 | Login petugas, scan, cek keaslian/pembayaran/status, tandai Used, tolak reuse, catat waktu | ✅ kamera (html5-qrcode) **atau** input manual / scanner USB |
| FR-060 | Rekap kehadiran | ✅ per event: terbit, hadir, belum, ditolak |

### 3.8 Reporting
| ID | Laporan | Format |
|---|---|---|
| FR-061 | Daftar acara | Web · PDF · XLSX |
| FR-062 + FR-064 | Penjualan & pendapatan per acara | Web · PDF · XLSX |
| FR-063 | Transaksi pembayaran | Web · PDF · XLSX |
| FR-065 | Penjualan per kategori tiket | Web · PDF · XLSX |
| FR-066 | Daftar peserta | Web · PDF · XLSX |
| FR-067 | Kehadiran peserta | Web · PDF · XLSX |
| FR-068 | Dashboard statistik (grafik 14 hari, komposisi kategori) | Web (Chart.js) |

---

## 4. Alur Bisnis

```
Organizer: buat event (draft) → tambah kategori tiket → ajukan (review)
Admin    : setujui → published  (tampil di katalog)
Customer : cari event → pilih tiket → [login] → checkout (data peserta)
           → BOOKING pending + stok direservasi (15 menit)
           → pilih metode bayar → TiketPay → webhook "paid"
           → booking paid, reserved→sold, E-TICKET + QR terbit → unduh PDF
           (tidak bayar 15 menit → expired, stok dilepas)
Officer  : pilih acara yang ditugaskan → scan QR → VALID (Used) / DITOLAK
Admin/EO : dashboard & laporan PDF/Excel
```

## 5. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan | Implementasi |
|---|---|---|---|
| NFR-001 | Performa | Halaman ≤ 3 detik | Query agregat + indeks (`status,event_date`, `status,expired_at`) |
| NFR-002 | Keamanan | Hash password | `password_hash()` (bcrypt) di model |
| NFR-003 | Keamanan | HTTPS produksi | `forcehttps` filter tersedia, wajib di produksi |
| NFR-004 | Keamanan | CSRF | Global, kecuali `webhooks/*` (diganti signature HMAC) |
| NFR-005/006 | Keamanan | Validasi server, SQLi & XSS | Validation CI4, Query Builder/binding, `esc()` di semua output |
| NFR-007 | Reliabilitas | DB transaction | Booking, pembayaran, refund, release stok |
| NFR-009–011 | Usability/Responsif | Desktop, tablet, ponsel | Bootstrap 5, diuji 390px |
| NFR-013 | Maintainability | MVC + Service Layer | Logika bisnis di `app/Services`, controller tipis |
| NFR-015 | Audit | Catat aktivitas penting | `activity_logs` + `payment_logs` |

---

## 6. Aturan Bisnis & Logika Sistem

### 6.1 Stok (anti-overselling)
```
available = quota − reserved_qty − sold_qty
Booking dibuat   : UPDATE … SET reserved_qty = reserved_qty + :q
                   WHERE id = :id AND status='active' AND quota − reserved_qty − sold_qty >= :q
                   → affectedRows ≠ 1  ⇒ "tiket baru saja habis", seluruh transaksi di-rollback
Pembayaran lunas : reserved_qty −= q, sold_qty += q
Expired / batal  : reserved_qty −= q
Refund           : sold_qty −= q, e-ticket → cancelled
```
Syarat stok berada **di dalam klausa WHERE**, sehingga pemeriksaan dan pengurangan terjadi dalam satu pernyataan atomik. Dua customer yang berebut tiket terakhir tidak bisa sama-sama berhasil.

### 6.2 Harga
`Total = Σ(harga × qty) + biaya layanan − diskon`. Biaya layanan default Rp5.000/transaksi, Rp0 untuk acara gratis. Harga disalin (snapshot) ke `booking_items.unit_price`.

### 6.3 Payment callback (TiketPay Sandbox / gateway sungguhan)
```
Header : X-Tiketin-Signature = HMAC-SHA256("event_id|reference|status|amount", secret)
1. payload lengkap?             → 400
2. signature valid (hash_equals) → 401
3. event_id sudah diproses?     → 200 "ignored: duplikat" (idempoten)
4. referensi ada?               → 404
5. nominal sama?                → 422
6. transisi status sah (UPDATE … WHERE payment_status='pending')
7. semua hasil dicatat di payment_logs
```
Jika pembayaran masuk setelah booking kedaluwarsa (stok sudah dilepas), pembayaran ditandai **refunded**, bukan menerbitkan tiket tanpa stok.

### 6.4 QR & Check-in
* QR berisi **token acak 160-bit** (`qr_token`), bukan nomor urut. Kode tiket `TX-XXXXXXXX` (tanpa karakter ambigu 0/O/1/I) untuk input manual.
* Urutan validasi: **keaslian → acara yang benar → booking lunas → tiket tidak dibatalkan → belum dipakai → hari-H acara**.
* Check-in atomik: `UPDATE e_tickets SET status='used' WHERE id=:id AND status='valid'`. Dua petugas yang memindai bersamaan hanya menghasilkan satu sukses.
* Setiap pemindaian (berhasil/ditolak) dicatat beserta petugas, acara, waktu, dan alasan.

### 6.5 Status
| Entitas | Status |
|---|---|
| Event | draft · review · published · archived |
| Booking | pending · paid · expired · cancelled · refunded |
| Payment | pending · paid · failed · expired · refunded |
| E-ticket | valid · used · cancelled |
| Check-in | success · rejected |

---

## 7. Rancangan Data (13 tabel)

`roles`, `users`, `event_categories`, `events`, `ticket_categories`, `event_officers`, `bookings`, `booking_items`, `payments`, `payment_logs`, `e_tickets`, `check_ins`, `activity_logs`. Kolom lengkap: `tiketin/database/db_tiketin.sql` dan `tiketin/app/Database/Migrations`.

```
roles 1─N users 1─N events N─1 event_categories
                     │ 1─N ticket_categories 1─N booking_items
                     │ 1─N event_officers N─1 users(officer)
users 1─N bookings N─1 events
bookings 1─N booking_items 1─N e_tickets 1─N check_ins N─1 users(officer)
bookings 1─N payments 1─N payment_logs
users 1─N activity_logs
```
Unique: `users.email`, `events.slug`, `bookings.booking_code`, `payments.payment_reference`, `e_tickets.ticket_code`, `e_tickets.qr_token`, `(event_id, officer_id)`.

## 8. UI/UX

| Elemen | Spesifikasi (selaras gambar referensi) |
|---|---|
| Primary / Secondary / Accent | `#5B21B6` violet · `#4F46E5` indigo · `#F59E0B` amber |
| Background | `#F6F5FB` |
| Tipografi | Plus Jakarta Sans |
| Komponen | Bootstrap 5.3, Bootstrap Icons, Chart.js, html5-qrcode |

Halaman customer: Beranda (hero, cari, kategori, populer, terbaru, cara beli) · Katalog · Detail & pilih tiket · Checkout (stepper 4 langkah) · Booking & bayar (hitung mundur) · Tiket Saya · Detail e-ticket · Profil.
Panel (sidebar): Dashboard · Kelola Event · Pemesanan · Pembayaran · Laporan · Check-in · (Admin) Pengguna, Kategori, Log Callback, Audit Log.

## 9. Routing Utama

| Method | URI | Akses |
|---|---|---|
| GET | `/`, `/events`, `/events/{slug}` | publik |
| GET/POST | `/login`, `/register` · POST `/logout` | tamu / login |
| GET | `/checkout/{slug}?qty[id]=n` | customer |
| GET/POST | `/customer/bookings[/{code}[/pay\|/cancel]]` | customer |
| GET | `/customer/tickets[/{code}[/pdf]]` | customer |
| GET/POST | `/sandbox/pay/{reference}` | customer |
| POST | `/webhooks/payment` | gateway (HMAC) |
| GET/POST/PUT/DELETE | `/manage/events…`, `/manage/tickets/{id}` | admin, organizer |
| GET/POST | `/manage/bookings…`, `/manage/payments`, `/manage/reports/{type}[/pdf\|/xlsx]` | admin, organizer (verify/refund: admin) |
| GET/POST/PUT | `/admin/users…`, `/admin/categories…`, `/admin/logs`, `/admin/payment-logs` | admin |
| GET/POST | `/officer`, `/officer/scan/{eventId}` | officer, admin, organizer |

## 10. Pengujian (kriteria penerimaan)

| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Customer registrasi / login | Akun dibuat, diarahkan ke dashboard |
| 2 | Tamu klik "Pesan" | Diminta login lalu kembali ke checkout |
| 3 | Booking 2 tiket | `reserved_qty` +2, booking pending, hitung mundur 15 menit |
| 4 | Bayar via sandbox | Booking paid, reserved→sold, 2 e-ticket terbit |
| 5 | Tidak bayar 15 menit | Booking expired, stok kembali |
| 6 | Webhook signature salah / nominal salah / duplikat | 401 / 422 / 200-ignored, tiket tidak bertambah |
| 7 | Pilih tiket yang habis | Ditolak di UI dan server |
| 8 | Scan tiket valid / ulang / acara lain / palsu | Berhasil / ditolak dengan alasan masing-masing |
| 9 | Organizer membuka event organizer lain | 404 |
| 10 | Customer membuka booking orang lain | 404 |
| 11 | Unduh laporan PDF & Excel | File valid |
| 12 | Konsistensi stok | `sold_qty` = Σ qty booking lunas untuk setiap kategori |

## 11. Ruang Lingkup Berikutnya (v2.1+)

Email e-ticket & reset password (SMTP/queue), integrasi Midtrans/Xendit produksi, voucher & promo, refund otomatis, notifikasi WhatsApp, pemilihan kursi, aplikasi mobile, multi-organizer marketplace dengan settlement.

## 12. Asumsi & Batasan

* Satu tiket = satu peserta = satu kali check-in; check-in hanya pada hari-H.
* Batas bayar 15 menit (dapat diatur di `app/Config/Tiketin.php` / `.env`).
* TiketPay Sandbox tidak memindahkan uang sungguhan; di produksi diganti gateway resmi yang memiliki webhook bertanda tangan.
* Waktu server Asia/Jakarta (WIB).
