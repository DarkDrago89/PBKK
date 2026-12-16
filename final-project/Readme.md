# Laporan Final Project: PesanYuk, Platform Pemesanan Makanan Multi-Restoran (Laravel)

- **Mata Kuliah:** Pemrograman Berbasis Kerangka Kerja (PBKK), Final Project berbasis *Project Based Learning*
- **Nama:** Agil Lukman Hakim Muchdi
- **NRP/Angkatan:** 5025241037/2024
- **Program Studi:** Teknik Informatika, Institut Teknologi Sepuluh Nopember
- **Kelompok:** Kelompok Bismillah A
  - Agil Lukman Hakim Muchdi (5025241037), saya
  - Berwyn Rafif Alvaro (5025241029)
  - Farrel Jatmiko Aji (5025241193)
- **Tema:** FOODORDER, aplikasi pemesanan makanan
- **Peran saya:** Backend dan pembayaran
- **Framework:** Laravel 13 · PHP 8.3+ · MySQL (SQLite untuk development) · Blade · Bootstrap 5 · Chart.js · Midtrans Snap Sandbox

| Tautan | Alamat |
|---|---|
| Source code kelompok | <https://github.com/DarkDrago89/FP-PBKK> |
| Aplikasi online (deploy di Wasmer) | <https://fp-pbkk.wasmer.app> |
| Video demo (9 menit 1 detik) | <https://youtu.be/GDTPAZo1wTk> |
| Laporan kelompok (PDF) | [04_LAPORAN](https://github.com/DarkDrago89/FP-PBKK/tree/main/04_LAPORAN) |
| Dokumen kebutuhan (PRD) | [docs/PRD.md](https://github.com/DarkDrago89/FP-PBKK/blob/main/docs/PRD.md) |

[![Thumbnail video demo PesanYuk, klik untuk menonton di YouTube](screenshots/Video_Demo_Thumbnail.png)](https://youtu.be/GDTPAZo1wTk)

---

## 1. Deskripsi Singkat

Di food court, kantin kampus, dan deretan restoran, pembeli harus antre di setiap stan untuk melihat menu, memesan, dan membayar. Restoran kecil umumnya belum punya sistem pemesanan digital, dan pengelola area kuliner butuh cara untuk menyaring restoran yang bergabung serta memantau transaksi.

**PesanYuk** menyelesaikan masalah itu dalam satu platform. Pembeli memesan dari **beberapa restoran dalam satu checkout**, membayar **sekali** lewat Midtrans Snap, lalu menerima **pop-up** setiap kali status pesanannya berubah. Penjual mengelola menu dan pesanan masuk, sedangkan super admin menyetujui restoran dan memantau seluruh transaksi.

### Ringkasan hasil

| Aspek | Hasil |
|---|---|
| Kebutuhan fungsional | Seluruh **33 kebutuhan Must** selesai. Dari 4 kebutuhan Should, 3 selesai penuh dan 1 sebagian (notifikasi browser) |
| Fungsi minimal Final Project | CRUD, autentikasi, role, validasi, dashboard, dan laporan, semuanya terpenuhi |
| Database | **10 tabel aplikasi** yang saling berelasi (syarat minimal 5 tabel) |
| Pengujian | **16/16** skenario black-box berhasil, **70 tes otomatis** (193 assertion) lulus |
| Kode | 23 controller, 9 model, 5 service, 9 Form Request, 4 policy, 2 middleware, 5 enum, 12 migration |

---

## 2. Gambaran Aplikasi

| Peran | Yang bisa dilakukan |
|---|---|
| **Tamu** | Melihat restoran, menu, dan rating, serta mencari menu tanpa login |
| **Pembeli** | Keranjang multi-restoran, checkout dine-in/takeaway, bayar lewat Midtrans, lacak pesanan, rating & ulasan, notifikasi |
| **Penjual** | Mendaftarkan restoran, kelola profil & buka/tutup toko, CRUD menu, terima/tolak pesanan, ubah status, laporan penjualan |
| **Super admin** | Menyetujui/menolak restoran, kelola pengguna & kategori, melihat semua transaksi, laporan platform |
| **Midtrans** (sistem eksternal) | Memproses pembayaran Snap dan mengirim webhook status pembayaran |

### Alur utama

```
Penjual daftar ──▶ Super admin menyetujui ──▶ Restoran tampil di katalog
                                                    │
Pembeli pilih menu dari ≥ 1 restoran ──▶ Keranjang ──▶ Checkout (dine-in / takeaway per restoran)
                                                    │   1 transaksi TRX-…, 1 pesanan per restoran, batas bayar 15 menit
                                                    ▼
             Midtrans Snap (QRIS, e-wallet, VA) ──webhook──▶ verifikasi signature ──▶ transaksi Dibayar
                                                    │
                                                    ▼
Penjual terima ──▶ Diproses ──▶ Siap ──▶ Selesai ──▶ Pembeli memberi rating
           (pembeli menerima pop-up setiap kali status berubah, tanpa refresh halaman)
```

### Arsitektur (MVC + Service Layer)

```
Browser ─▶ routes/web.php ─▶ Middleware (auth, role:…, EnsureUserIsActive, throttle login)
        ─▶ Controller (tipis) + Form Request (validasi) + Policy (hak akses data)
        ─▶ Service: CheckoutService · PaymentService · MidtransService · OrderService · ReportService
        ─▶ Model Eloquent ─▶ MySQL / SQLite

Midtrans ─▶ POST /midtrans/notification ─▶ MidtransWebhookController ─▶ PaymentService
```

Logika bisnis seperti checkout dan pembayaran sengaja ditempatkan di `app/Services`. Dengan begitu webhook Midtrans dan tombol *Cek status pembayaran* memanggil fungsi yang sama.

---

## 3. Kontribusi Saya

Di kelompok, saya memegang **backend dan pembayaran**. Repository kelompok juga berada di akun GitHub saya ([DarkDrago89/FP-PBKK](https://github.com/DarkDrago89/FP-PBKK)).

| Bagian | Yang saya kerjakan | Lokasi kode |
|---|---|---|
| Database | Migration 10 tabel aplikasi, model Eloquent beserta relasinya | `database/migrations`, `app/Models` |
| Checkout | Satu checkout dipecah menjadi satu pesanan per restoran, harga menu disalin ke pesanan | `app/Services/CheckoutService.php` |
| Pembayaran | Integrasi Midtrans Snap, webhook dengan verifikasi signature, cek status ke API Midtrans, kedaluwarsa 15 menit | `app/Services/MidtransService.php`, `PaymentService.php`, `MidtransWebhookController.php` |
| Status pesanan | Enum `OrderStatus` dengan aturan transisi yang sah | `app/Enums/OrderStatus.php` |
| Artefak | Export `database.sql` dan README instalasi | `02_DATABASE/`, `01_SOURCE_CODE/aplikasi-web/README.md` |

Pembagian kontribusi kelompok sesuai laporan:

| Kontributor | Tugas utama | Kontribusi |
|---|---|---|
| **Agil Lukman Hakim Muchdi** | Backend dan pembayaran | 26,67% |
| Berwyn Rafif Alvaro | Modul penjual dan super admin, dashboard, laporan, pengujian dan screenshot | 26,67% |
| Farrel Jatmiko Aji | Frontend pembeli, notifikasi pop-up, rating, tampilan responsif, video demo | 26,67% |
| Asisten AI | Pembetulan bug selama pengembangan dan pengujian | 20% |

---

## 4. Perancangan Sistem

### 4.1 Use case diagram

Empat aktor manusia (Tamu, Pembeli, Penjual, Super Admin) dan satu sistem eksternal (Midtrans Sandbox). Pembeli mewarisi kemampuan Tamu. *Checkout* meng-include *Bayar via Midtrans Snap*, sedangkan *Cek status pembayaran* meng-extend pembayaran sebagai cadangan jika webhook tidak sampai.

<a href="diagram/UseCase.png"><img src="diagram/UseCase.png" width="640"></a>

### 4.2 Activity diagram

| Pemesanan, pembayaran, dan pemrosesan pesanan | Pendaftaran dan approval restoran |
|---|---|
| <a href="diagram/ActivityDiagram.png"><img src="diagram/ActivityDiagram.png" width="420"></a> | <a href="diagram/ActivityDiagram-Approval.png"><img src="diagram/ActivityDiagram-Approval.png" width="420"></a> |

### 4.3 Siklus status pesanan

Setiap pesanan per restoran melewati enam status. Satu transaksi bisa berisi pesanan dengan status berbeda, misalnya nasi sudah **Siap** sementara minuman masih **Diproses**.

```
Menunggu Pembayaran ──bayar (webhook)──▶ Menunggu Konfirmasi ──terima──▶ Diproses ──▶ Siap ──▶ Selesai
        │                                         │
        └──lewat 15 menit / gagal──▶ Dibatalkan ◀──┘ tolak (refund simulasi)
```

`Selesai` dan `Dibatalkan` adalah status akhir. Pesanan yang sudah diproses tidak bisa dibatalkan.

### 4.4 Database

<a href="diagram/ERD.png"><img src="diagram/ERD.png" width="700"></a>

| Tabel | Fungsi |
|---|---|
| `users` | Akun semua peran: pembeli, penjual, admin |
| `restaurants` | Profil restoran, jam buka, status approval |
| `categories` | Kategori menu yang dipakai semua restoran |
| `menus` | Menu beserta harga, foto, dan ketersediaan |
| `cart_items` | Isi keranjang pembeli |
| `transactions` | Satu pembayaran Midtrans per checkout |
| `orders` | Pesanan per restoran dalam satu transaksi |
| `order_items` | Detail item dengan **salinan** nama dan harga menu |
| `reviews` | Rating 1–5 dan ulasan, satu per pesanan |
| `notifications` | Notifikasi in-app bawaan Laravel |

| Keputusan desain | Alasan |
|---|---|
| `transactions` 1–N `orders` | Pembeli cukup bayar sekali, tetapi setiap restoran memproses pesanannya sendiri |
| `order_items.menu_name` & `price` (salinan) | Penjual yang mengubah harga menu tidak mengubah tagihan pesanan lama |
| `reviews.order_id` unik | Satu pesanan hanya bisa diberi rating sekali |
| Skema lewat migration | Skema yang sama berjalan di SQLite (development dan tes) maupun MySQL (demo) |

---

## 5. Implementasi Bagian Saya

### 5.1 Checkout multi-restoran, [CheckoutService.php](https://github.com/DarkDrago89/FP-PBKK/blob/main/01_SOURCE_CODE/aplikasi-web/app/Services/CheckoutService.php)

Item keranjang dikelompokkan per restoran. Semua langkah berjalan di dalam **satu transaksi database**, jadi kalau satu langkah gagal tidak ada data setengah jadi.

```php
return DB::transaction(function () use ($user, $choices) {
    $groups = $this->cartGroups($user);                  // item keranjang per restoran

    $transaction = Transaction::create([
        'code' => 'TRX-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4)),
        'total_amount' => $groups->sum('subtotal'),
        'payment_status' => PaymentStatus::Pending,
        'expired_at' => now()->addMinutes(config('services.midtrans.expiry_minutes')),  // 15 menit
    ]);

    foreach ($groups as $restaurantId => $group) {
        $order = $transaction->orders()->create([...]);  // 1 pesanan per restoran
        foreach ($group->items as $item) {
            $order->items()->create([
                'menu_name' => $item->menu->name,        // salin nama & harga saat ini
                'price' => $item->menu->price,
                ...
            ]);
        }
    }

    $user->cartItems()->delete();
    return $transaction;
});
```

### 5.2 Webhook Midtrans, [MidtransWebhookController.php](https://github.com/DarkDrago89/FP-PBKK/blob/main/01_SOURCE_CODE/aplikasi-web/app/Http/Controllers/MidtransWebhookController.php)

Endpoint webhook harus bisa dipanggil server Midtrans, jadi dikecualikan dari CSRF. Sebagai gantinya, setiap notifikasi diperiksa berlapis:

```
signature valid? ──tidak──▶ 403        transaksi ada? ──tidak──▶ 404        nominal sama? ──tidak──▶ 422
        │ ya                                   │ ya                                  │ ya
        └──────────────────────────────────────┴─────────────────────────────────────┴──▶ PaymentService
```

Signature dihitung ulang dengan SHA-512 dari `order_id + status_code + gross_amount + server key`, lalu dibandingkan dengan `hash_equals()` agar aman dari *timing attack* ([MidtransService.php](https://github.com/DarkDrago89/FP-PBKK/blob/main/01_SOURCE_CODE/aplikasi-web/app/Services/MidtransService.php)):

```php
$expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

return hash_equals($expected, (string) $payload['signature_key']);
```

### 5.3 Pembayaran yang idempoten, [PaymentService.php](https://github.com/DarkDrago89/FP-PBKK/blob/main/01_SOURCE_CODE/aplikasi-web/app/Services/PaymentService.php)

Midtrans bisa mengirim notifikasi yang sama lebih dari sekali, dan pembeli juga bisa menekan *Cek status pembayaran* di saat yang bersamaan. Baris transaksi dikunci dengan `lockForUpdate()` dan hanya transaksi yang masih **Pending** yang diubah:

```php
$trx = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

if ($trx->payment_status !== PaymentStatus::Pending) {
    return false;                       // sudah diproses sebelumnya: abaikan
}

$trx->update(['payment_status' => PaymentStatus::Paid, 'payment_method' => $method, 'paid_at' => now()]);

foreach ($trx->orders as $order) {
    $order->transitionTo(OrderStatus::MenungguKonfirmasi);   // lalu setiap penjual dinotifikasi
}
```

Transaksi yang lewat 15 menit tanpa dibayar dibatalkan oleh scheduler (`php artisan schedule:work`). Tanpa scheduler pun pembatalan tetap terjadi, karena endpoint polling notifikasi ikut memeriksa transaksi yang kedaluwarsa.

### 5.4 Aturan transisi status, [OrderStatus.php](https://github.com/DarkDrago89/FP-PBKK/blob/main/01_SOURCE_CODE/aplikasi-web/app/Enums/OrderStatus.php)

Semua aksi yang mengubah status pesanan, baik dari sistem maupun dari penjual, lewat satu aturan yang sama:

```php
public function canTransitionTo(self $to): bool
{
    return match ($this) {
        self::MenungguPembayaran => in_array($to, [self::MenungguKonfirmasi, self::Dibatalkan], true),
        self::MenungguKonfirmasi => in_array($to, [self::Diproses, self::Dibatalkan], true),
        self::Diproses => $to === self::Siap,
        self::Siap => $to === self::Selesai,
        self::Selesai, self::Dibatalkan => false,     // status akhir
    };
}
```

Karena aturannya ada di satu tempat, transisi yang tidak sah (misalnya dari **Selesai** kembali ke **Diproses**) pasti ditolak. Aturan ini diuji oleh 13 unit test di `tests/Unit/OrderStatusTest.php`.

---

## 6. Tampilan Aplikasi

Screenshot diambil dari aplikasi yang berjalan dengan data demo seeder. Klik thumbnail untuk ukuran penuh. Screenshot lengkap (40 halaman desktop dan 6 halaman HP) ada di [03_DOKUMENTASI/Screenshot](https://github.com/DarkDrago89/FP-PBKK/tree/main/03_DOKUMENTASI/Screenshot).

### 6.1 Alur pembeli dan pembayaran

| No | Halaman | Keterangan | Screenshot |
|---|---|---|---|
| 1 | Beranda | Katalog restoran, kategori, pencarian menu | <a href="screenshots/01-beranda.png"><img src="screenshots/01-beranda.png" width="200"></a> |
| 2 | Daftar pembeli | Registrasi akun pembeli | <a href="screenshots/07-daftar-pembeli.png"><img src="screenshots/07-daftar-pembeli.png" width="200"></a> |
| 3 | Keranjang | Menu dari beberapa restoran, subtotal per restoran | <a href="screenshots/12-keranjang.png"><img src="screenshots/12-keranjang.png" width="200"></a> |
| 4 | Checkout | Pilih dine-in atau takeaway untuk tiap restoran | <a href="screenshots/13-checkout.png"><img src="screenshots/13-checkout.png" width="200"></a> |
| 5 | Validasi checkout | Dine-in tanpa nomor meja ditolak | <a href="screenshots/14-checkout-validasi-nomor-meja.png"><img src="screenshots/14-checkout-validasi-nomor-meja.png" width="200"></a> |
| 6 | Menunggu pembayaran | Halaman Snap dengan batas waktu 15 menit | <a href="screenshots/15-pembayaran-menunggu.png"><img src="screenshots/15-pembayaran-menunggu.png" width="200"></a> |
| 7 | Pembayaran berhasil | 1 transaksi menghasilkan 2 pesanan | <a href="screenshots/16-pembayaran-berhasil.png"><img src="screenshots/16-pembayaran-berhasil.png" width="200"></a> |
| 8 | Lacak pesanan | Timeline status per restoran | <a href="screenshots/17-lacak-pesanan.png"><img src="screenshots/17-lacak-pesanan.png" width="200"></a> |
| 9 | Pop-up notifikasi | Muncul tanpa refresh saat penjual mengubah status | <a href="screenshots/37-popup-notifikasi-realtime.png"><img src="screenshots/37-popup-notifikasi-realtime.png" width="200"></a> |

### 6.2 Penjual dan super admin

| No | Halaman | Keterangan | Screenshot |
|---|---|---|---|
| 10 | Pesanan masuk | Pesanan menunggu konfirmasi, lengkap dengan nomor meja dan catatan | <a href="screenshots/21-penjual-pesanan-masuk.png"><img src="screenshots/21-penjual-pesanan-masuk.png" width="200"></a> |
| 11 | Pesanan diproses | Setelah diterima, pesanan berpindah ke Diproses | <a href="screenshots/22-penjual-pesanan-diproses.png"><img src="screenshots/22-penjual-pesanan-diproses.png" width="200"></a> |
| 12 | Laporan penjualan | Rekap bulanan dan menu terlaris | <a href="screenshots/26-penjual-laporan-penjualan.png"><img src="screenshots/26-penjual-laporan-penjualan.png" width="200"></a> |
| 13 | Dashboard super admin | Statistik platform dan grafik penjualan | <a href="screenshots/30-admin-dashboard.png"><img src="screenshots/30-admin-dashboard.png" width="200"></a> |
| 14 | Approval restoran | Setujui atau tolak dengan alasan wajib | <a href="screenshots/31-admin-approval-restoran.png"><img src="screenshots/31-admin-approval-restoran.png" width="200"></a> |
| 15 | Akses ditolak | Pembeli membuka halaman admin mendapat 403 | <a href="screenshots/36-akses-ditolak-403.png"><img src="screenshots/36-akses-ditolak-403.png" width="200"></a> |

### 6.3 Tampilan HP

<a href="screenshots/m1-beranda.png"><img src="screenshots/m1-beranda.png" width="220"></a>
<a href="screenshots/m3-lacak-pesanan.png"><img src="screenshots/m3-lacak-pesanan.png" width="220"></a>

---

## 7. Hasil Pengujian

### 7.1 Black-box testing

| ID | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| TC-01 | Registrasi dengan email yang sudah terdaftar | Ditolak, muncul pesan email sudah digunakan | ✅ Berhasil |
| TC-02 | Login dengan password salah | Ditolak, tetap di halaman login | ✅ Berhasil |
| TC-03 | Pembeli membuka URL dashboard admin | Halaman 403 | ✅ Berhasil |
| TC-04 | Penjual mengubah menu restoran lain | Halaman 403 | ✅ Berhasil |
| TC-05 | Tamu menekan *Tambah ke keranjang* | Diarahkan ke login, lalu kembali ke menu semula | ✅ Berhasil |
| TC-06 | Tambah menu dengan harga negatif | Pesan error di bawah field harga | ✅ Berhasil |
| TC-07 | Checkout dine-in tanpa nomor meja | Ditolak, nomor meja wajib diisi | ✅ Berhasil |
| TC-08 | Checkout menu dari 2 restoran | 1 transaksi dan 2 pesanan | ✅ Berhasil |
| TC-09 | Pembayaran berhasil lewat webhook *settlement* | Transaksi Dibayar, penjual menerima notifikasi | ✅ Berhasil |
| TC-10 | Pembayaran dibiarkan lewat 15 menit | Transaksi Gagal, semua pesanan Dibatalkan | ✅ Berhasil |
| TC-11 | Webhook dengan signature palsu | Ditolak (403), status tidak berubah | ✅ Berhasil |
| TC-12 | Penjual mengubah status menjadi Siap | Pembeli menerima pop-up tanpa refresh | ✅ Berhasil |
| TC-13 | Rating kedua untuk pesanan yang sama | Ditolak | ✅ Berhasil |
| TC-14 | Admin menolak restoran tanpa alasan | Ditolak, alasan wajib diisi | ✅ Berhasil |
| TC-15 | Filter laporan penjual per bulan | Total hanya menghitung pesanan Selesai | ✅ Berhasil |
| TC-16 | Halaman pembeli dibuka di layar HP | Tidak ada scroll horizontal | ✅ Berhasil |

Skenario TC-07 sampai TC-11 menguji bagian yang saya kerjakan (checkout dan pembayaran). TC-09 diuji dengan payload webhook simulasi, karena tes otomatis tidak memanggil server Midtrans sungguhan.

### 7.2 Tes otomatis (`php artisan test`)

| File tes | Jumlah | Cakupan |
|---|---|---|
| `Feature/AuthTest` | 11 | Registrasi, login, peran, akun nonaktif, penyusupan peran lewat form |
| `Feature/PaymentTest` | 10 | Webhook, signature, idempotensi, kedaluwarsa, cek status Midtrans |
| `Feature/SellerTest` | 10 | CRUD menu, siklus status pesanan, tolak pesanan, hak akses penjual |
| `Feature/CartCheckoutTest` | 8 | Keranjang, restoran tutup, checkout multi-restoran, salinan harga |
| `Feature/AdminTest` | 6 | Approval restoran, nonaktif pengguna, CRUD kategori |
| `Feature/CatalogTest` | 5 | Katalog, pencarian, filter kategori, redirect setelah login |
| `Feature/ReviewTest` | 4 | Rating sekali per pesanan, rentang 1–5, rata-rata rating |
| `Feature/ReportTest` | 3 | Laporan penjual dan laporan platform |
| `Unit/OrderStatusTest` | 13 | Transisi status pesanan yang sah dan tidak sah |
| **Total** | **70** | **193 assertion, semua lulus** |

---

## 8. Video Demo

Video demo diunggah ke YouTube: **<https://youtu.be/GDTPAZo1wTk>**. Klik waktu di tabel untuk langsung membuka bagian tersebut.

| Waktu | Bagian |
|---|---|
| [0:24](https://youtu.be/GDTPAZo1wTk?t=24) | Deploy di Wasmer dan database MySQL |
| [1:20](https://youtu.be/GDTPAZo1wTk?t=80) | Masuk dan daftar akun pembeli |
| [2:34](https://youtu.be/GDTPAZo1wTk?t=154) | Memilih restoran dan menambah menu ke keranjang |
| [2:49](https://youtu.be/GDTPAZo1wTk?t=169) | Keranjang dan checkout |
| [3:07](https://youtu.be/GDTPAZo1wTk?t=187) | Pembayaran Midtrans Snap (QRIS) dan simulator sandbox |
| [4:01](https://youtu.be/GDTPAZo1wTk?t=241) | Super admin: dashboard, kelola restoran, pengguna |
| [5:08](https://youtu.be/GDTPAZo1wTk?t=308) | Mendaftarkan restoran baru sebagai penjual |
| [7:02](https://youtu.be/GDTPAZo1wTk?t=422) | Super admin menyetujui restoran |
| [7:20](https://youtu.be/GDTPAZo1wTk?t=440) | Penjual: pesanan masuk, kelola menu, laporan penjualan |
| [8:25](https://youtu.be/GDTPAZo1wTk?t=505) | Pesanan kedua sampai pembayaran QRIS |

Daftar bab lengkap ada di [05_VIDEO_DEMO/README.md](https://github.com/DarkDrago89/FP-PBKK/blob/main/05_VIDEO_DEMO/README.md).

---

## 9. Cara Menjalankan

**Prasyarat:** PHP 8.3+ dan Composer. Bootstrap, Bootstrap Icons, dan Chart.js dimuat dari CDN, jadi tidak perlu `npm`.

```bash
git clone https://github.com/DarkDrago89/FP-PBKK.git
cd FP-PBKK/01_SOURCE_CODE/aplikasi-web
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # 10 tabel + data demo (20 restoran, 300 menu)
php artisan storage:link
php artisan serve               # buka http://localhost:8000
```

Agar transaksi yang tidak dibayar otomatis dibatalkan setelah 15 menit, jalankan `php artisan schedule:work` di terminal kedua. Konfigurasi kunci Midtrans Sandbox dan pindah ke MySQL dijelaskan di [README aplikasi](https://github.com/DarkDrago89/FP-PBKK/blob/main/01_SOURCE_CODE/aplikasi-web/README.md).

### Akun demo

Semua akun dibuat oleh `DatabaseSeeder` dengan password `password`.

| Peran | Email |
|---|---|
| Super admin | `admin@pesanyuk.test` |
| Pembeli | `pembeli@pesanyuk.test` |
| Penjual | `penjual@pesanyuk.test` (Warung Bu Sri) |

---

## 10. Kesimpulan

PesanYuk berhasil dibangun dengan Laravel 13, MySQL, Bootstrap 5, dan Midtrans Snap Sandbox, serta memenuhi seluruh fungsi minimal Final Project: CRUD, autentikasi, role, validasi, dashboard, dan laporan. Seluruh 33 kebutuhan Must selesai, 16 skenario uji berhasil, dan 70 tes otomatis lulus.

### Yang saya pelajari dari bagian backend dan pembayaran

- **Transaksi database untuk proses berlapis.** Checkout membuat transaksi, beberapa pesanan, dan item pesanan sekaligus. `DB::transaction()` memastikan semuanya tersimpan bersama atau tidak sama sekali.
- **Endpoint publik harus memverifikasi sendiri pengirimnya.** Webhook tidak bisa memakai CSRF, jadi keamanannya bergantung pada signature SHA-512, pengecekan nominal, dan `hash_equals()`.
- **Pembayaran harus idempoten.** Notifikasi ganda dan klik *Cek status* yang bersamaan ditangani dengan `lockForUpdate()` dan pengecekan status Pending, sehingga pesanan tidak diproses dua kali.
- **Aturan status lebih aman di satu tempat.** Enum `OrderStatus` dengan `canTransitionTo()` membuat semua controller dan service mengikuti aturan yang sama, dan mudah diuji dengan unit test.
- **Data historis perlu disalin.** Menyimpan nama dan harga menu di `order_items` membuat laporan dan riwayat pesanan tetap benar walaupun penjual mengubah menunya.

### Pengembangan selanjutnya

- Web Push penuh dengan service worker agar notifikasi tetap muncul saat tab ditutup.
- Mengganti polling 5 detik dengan WebSocket (misalnya Laravel Reverb).
- Fitur yang tertunda: lupa password, bayar di kasir, balas ulasan, export laporan CSV/PDF.
- Refund otomatis lewat API Midtrans jika aplikasi dikembangkan ke tahap produksi.

---

## 11. Referensi

- Laravel 13.x Documentation: [Database Transactions](https://laravel.com/docs/13.x/database#database-transactions), [Eloquent](https://laravel.com/docs/13.x/eloquent), [Migrations](https://laravel.com/docs/13.x/migrations), [Validation](https://laravel.com/docs/13.x/validation), [Authorization](https://laravel.com/docs/13.x/authorization), [Middleware](https://laravel.com/docs/13.x/middleware), [Task Scheduling](https://laravel.com/docs/13.x/scheduling), [HTTP Tests](https://laravel.com/docs/13.x/http-tests)
- [Midtrans Documentation](https://docs.midtrans.com): Snap dan HTTP Notification (webhook)
- [Bootstrap 5.3](https://getbootstrap.com/docs/5.3/) dan [Chart.js](https://www.chartjs.org/docs/latest/)
- Repository dan laporan kelompok: [github.com/DarkDrago89/FP-PBKK](https://github.com/DarkDrago89/FP-PBKK)
