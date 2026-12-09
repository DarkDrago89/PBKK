# Laporan Tugas Minggu 13: Setup Laravel & Hello World

- **Mata Kuliah:** Pemrograman Berbasis Kerangka Kerja (PBKK)
- **Nama:** Agil Lukman Hakim Muchdi
- **NRP/Angkatan:** 5025241037/2024
- **Program Studi:** Teknik Informatika, Institut Teknologi Sepuluh Nopember
- **Materi:** PBKK-Laravel. Mengenal framework PHP **Laravel**, melakukan **setup** project, lalu membuat aplikasi **Hello World**.
- **Framework:** Laravel 13.46.0 · PHP 8.5.12 · Composer 2.11.2 · SQLite (bawaan)

---

## 1. Deskripsi Singkat

Bagi web developer, framework sudah menjadi alat kerja wajib. Materi minggu ini memperkenalkan **Laravel**, framework PHP buatan **Taylor Otwell** yang terkenal dengan jargon *"the clean code"* dan sempat menduduki papan atas framework PHP terbaik, mengungguli Zend Framework, CodeIgniter, dan Yii.

Tugasnya ada dua:

1. **Setup Laravel**: memasang project Laravel baru dan menjalankannya di server lokal.
2. **Hello World**: menampilkan tulisan *Hello World* dari aplikasi Laravel.

Hello World dibuat dalam **tiga cara**, dari yang paling sederhana sampai yang sesuai pola MVC:

| No | URL | Cara | Penjelasan |
|---|---|---|---|
| 1 | `/hello` | **Route closure** | Fungsi di `routes/web.php` langsung mengembalikan teks `Hello World` |
| 2 | `/hello-world` | **Controller + View** | `HelloController@index` mengirim data `nama = World` ke view Blade `hello.blade.php` |
| 3 | `/hello/{nama}` | **Route parameter** | Nama di URL diteruskan ke `HelloController@sapa`, misalnya `/hello/Agil` → *Hello Agil!* |

### Tujuan Praktikum

- [x] Memasang Laravel dengan **Composer** dan menjalankannya dengan `php artisan serve`.
- [x] Membuat Hello World memakai **route**, **controller**, dan **view Blade**.
- [x] Memakai **route parameter** dan memastikan output Blade aman dari sisipan HTML (XSS).
- [x] Menguji hasil dengan **feature test** bawaan Laravel (`php artisan test`).

---

## 2. Mengenal Laravel

Laravel adalah framework PHP berbasis pola **MVC** (*Model-View-Controller*). Beberapa fitur utamanya:

| Fitur | Fungsi | Dipakai di tugas ini |
|---|---|---|
| **Composer** | Manajer paket PHP, dipakai untuk memasang Laravel dan library-nya | `composer create-project` |
| **Artisan** | Alat baris perintah Laravel: menjalankan server, membuat file, migrasi, test | `serve`, `make:controller`, `route:list`, `test` |
| **Routing** | Memetakan URL ke closure atau method controller | `routes/web.php` |
| **Blade** | Template engine. `{{ $var }}` otomatis di-escape | `resources/views/hello.blade.php` |
| **Eloquent ORM** | Model untuk mengakses database dengan objek PHP | Belum dipakai (migrasi bawaan sudah jalan di SQLite) |
| **PHPUnit** | Pengujian otomatis yang sudah terpasang sejak awal | `tests/Feature/HelloWorldTest.php` |

Karena tugas-tugas sebelumnya memakai CodeIgniter 4, berikut perbandingan singkatnya:

| | CodeIgniter 4 | Laravel 13 |
|---|---|---|
| Membuat project | `composer create-project codeigniter4/appstarter` | `composer create-project laravel/laravel` |
| Alat CLI | `php spark` | `php artisan` |
| Menjalankan server | `php spark serve` (port 8080) | `php artisan serve` (port 8000) |
| File route | `app/Config/Routes.php` | `routes/web.php` |
| Sintaks route | `$routes->get('/hello', 'Hello::index');` | `Route::get('/hello', [HelloController::class, 'index']);` |
| View | PHP biasa + `esc()` | **Blade**, `{{ }}` otomatis di-escape |
| Daftar route | `php spark routes` | `php artisan route:list` |
| Konfigurasi | `.env` + `app/Config/*.php` | `.env` + `config/*.php` |
| Database awal | Diatur manual | SQLite + migrasi bawaan langsung dijalankan saat instalasi |

---

## 3. Alur Request di Laravel

```
Browser ──GET /hello/Agil──▶ public/index.php ──▶ Router (routes/web.php)
                                                     │
                     ┌───────────────────────────────┼────────────────────────────────┐
                     ▼                               ▼                                ▼
          /hello → closure               /hello-world → HelloController@index   /hello/{nama} → HelloController@sapa($nama)
          return 'Hello World'           view('hello', ['nama' => 'World'])      view('hello', ['nama' => $nama])
                     │                               │                                │
                     │                               └──────────────┬─────────────────┘
                     ▼                                              ▼
              Teks polos                            resources/views/hello.blade.php
                     │                                   {{ $nama }}  (di-escape)
                     └───────────────────────▶ Response HTML ◀──────┘ ──▶ Browser
```

---

## 4. Tahapan Pengerjaan

| No | Tahap | Perintah / File | Hasil |
|---|---|---|---|
| 1 | Cek prasyarat | `php -v`, `composer -V` | PHP 8.5.12 dan Composer 2.11.2 terpasang |
| 2 | Buat project | `composer create-project laravel/laravel hello-world` | Laravel 13.46.0 + `.env` + `APP_KEY` + SQLite + migrasi bawaan |
| 3 | Jalankan server | `php artisan serve --port=8000` | Halaman welcome Laravel tampil di `localhost:8000` |
| 4 | Buat controller & test | `php artisan make:controller HelloController`, `php artisan make:test HelloWorldTest` | File kerangka dibuat oleh Artisan |
| 5 | Tulis route | `routes/web.php` | Route `/hello`, `/hello-world`, `/hello/{nama}` |
| 6 | Tulis controller | `app/Http/Controllers/HelloController.php` | Method `index()` dan `sapa($nama)` |
| 7 | Tulis view | `resources/views/hello.blade.php` | Halaman Hello World |
| 8 | Uji coba | Browser + `php artisan test` | Semua halaman tampil, 7 test lulus |

### 4.1 Cek prasyarat

Laravel 13 membutuhkan **PHP 8.3+** dan **Composer**. Extension PHP yang dipakai: `mbstring`, `openssl`, `pdo_sqlite`, `fileinfo`, `curl`, `zip`.

<a href="screenshots/01-cek-php-composer.png"><img src="screenshots/01-cek-php-composer.png" width="640"></a>

### 4.2 Membuat project Laravel

```bash
cd TugasMinggu13
composer create-project laravel/laravel hello-world
```

Composer mengunduh kerangka `laravel/laravel` dan 110 paket, lalu menjalankan beberapa skrip secara otomatis: menyalin `.env.example` → `.env`, membuat `APP_KEY` (`key:generate`), membuat `database/database.sqlite`, dan menjalankan migrasi bawaan (`users`, `cache`, `jobs`).

<a href="screenshots/02-composer-create-project.png"><img src="screenshots/02-composer-create-project.png" width="640"></a>

Satu perubahan pada `.env` (dan `.env.example`): `APP_NAME="Hello World"`.

### 4.3 Menjalankan server

```bash
cd hello-world
php artisan serve --port=8000
```

<a href="screenshots/03-artisan-version-serve.png"><img src="screenshots/03-artisan-version-serve.png" width="640"></a>

Halaman `http://localhost:8000` menampilkan **welcome page Laravel 13**. Ini tanda instalasi berhasil:

<a href="screenshots/04-welcome-laravel.png"><img src="screenshots/04-welcome-laravel.png" width="700"></a>

### 4.4 Membuat controller dan test dengan Artisan

```bash
php artisan make:controller HelloController
php artisan make:test HelloWorldTest
```

<a href="screenshots/05-make-controller-test.png"><img src="screenshots/05-make-controller-test.png" width="700"></a>

---

## 5. Struktur Folder

Hanya file bertanda ✏️ yang diubah atau ditambahkan. Sisanya bawaan Laravel.

```
TugasMinggu13/
├── Readme.md                               # laporan ini
├── .vs/tasks.vs.json                       # menu "Jalankan" di Visual Studio
├── screenshots/                            # bukti pengerjaan
└── hello-world/                            # project Laravel 13
    ├── jalankan.bat                ✏️      # composer install + .env + migrate + serve
    ├── .env / .env.example         ✏️      # APP_NAME="Hello World", DB_CONNECTION=sqlite
    ├── app/Http/Controllers/
    │   ├── Controller.php                  # controller induk
    │   └── HelloController.php     ✏️      # index() dan sapa($nama)
    ├── resources/views/
    │   ├── welcome.blade.php               # halaman awal bawaan
    │   └── hello.blade.php         ✏️      # view Hello World
    ├── routes/web.php              ✏️      # /, /hello, /hello-world, /hello/{nama}
    ├── tests/Feature/
    │   └── HelloWorldTest.php      ✏️      # 5 feature test
    ├── database/database.sqlite            # database SQLite (dibuat otomatis)
    ├── public/index.php                    # pintu masuk semua request
    ├── bootstrap/ · config/ · storage/
    └── vendor/                             # paket Composer (tidak di-commit)
```

---

## 6. Potongan Kode

### 6.1 Route (`routes/web.php`)

Ada tiga cara Hello World. Route `/hello` memakai **closure**, dua route lainnya diarahkan ke **controller** dan diberi **nama** (`hello.index`, `hello.sapa`).

<a href="screenshots/k01-routes-web.png"><img src="screenshots/k01-routes-web.png" width="640"></a>

### 6.2 Controller (`HelloController`)

Kedua method memakai view yang sama. Yang berbeda hanya nilai `nama` yang dikirim: `World` untuk `index()`, atau nilai dari URL untuk `sapa($nama)`. Laravel otomatis mengisi argumen `$nama` dari segmen `{nama}` pada route.

<a href="screenshots/k02-hello-controller.png"><img src="screenshots/k02-hello-controller.png" width="640"></a>

### 6.3 View Blade (`hello.blade.php`)

`{{ $nama }}` dicetak dengan **escape** otomatis (`htmlspecialchars`), jadi input dari URL tidak bisa menyisipkan tag HTML atau skrip. Halaman ini juga menampilkan versi Laravel (`app()->version()`) dan nama route yang sedang dibuka.

<a href="screenshots/k03-hello-blade.png"><img src="screenshots/k03-hello-blade.png" width="700"></a>

### 6.4 Feature test (`HelloWorldTest`)

<a href="screenshots/k04-hello-world-test.png"><img src="screenshots/k04-hello-world-test.png" width="640"></a>

### 6.5 Daftar route (`php artisan route:list`)

<a href="screenshots/11-route-list.png"><img src="screenshots/11-route-list.png" width="640"></a>

---

## 7. Hasil Pengujian

Semua skenario diuji pada Laravel 13.46.0 + PHP 8.5.12 dengan `php artisan serve`. Screenshot diambil dari aplikasi yang benar-benar berjalan, memakai Google Chrome *headless*. Bingkai di atas setiap gambar menampilkan **URL yang dibuka** dan **kode status HTTP**. Klik thumbnail untuk melihat ukuran penuh.

| No | Skenario | URL | Hasil | Screenshot |
|---|---|---|---|---|
| 1 | Instalasi berhasil | `/` | Welcome page Laravel 13, versi `v13.46.0` | <a href="screenshots/04-welcome-laravel.png"><img src="screenshots/04-welcome-laravel.png" width="220"></a> |
| 2 | Hello World (closure) | `/hello` | Teks polos **Hello World** | <a href="screenshots/06-hello-closure.png"><img src="screenshots/06-hello-closure.png" width="220"></a> |
| 3 | Hello World (controller + view) | `/hello-world` | **Hello World!**, route `hello.index` | <a href="screenshots/07-hello-world-controller-view.png"><img src="screenshots/07-hello-world-controller-view.png" width="220"></a> |
| 4 | Route parameter | `/hello/Agil` | **Hello Agil!**, route `hello.sapa` | <a href="screenshots/08-hello-parameter-nama.png"><img src="screenshots/08-hello-parameter-nama.png" width="220"></a> |
| 5 | Input berisi tag HTML | `/hello/<marquee>Agil` | Tag tampil sebagai **teks biasa**, tidak dijalankan browser (di-escape oleh Blade) | <a href="screenshots/09-hello-input-html-di-escape.png"><img src="screenshots/09-hello-input-html-di-escape.png" width="220"></a> |
| 6 | Parameter berisi `/` | `/hello/agil/lukman` | **404 Not Found**, karena `{nama}` hanya cocok dengan satu segmen URL | <a href="screenshots/10-route-tidak-cocok-404.png"><img src="screenshots/10-route-tidak-cocok-404.png" width="220"></a> |
| 7 | Pengujian otomatis | `php artisan test` | **7 passed (15 assertions)** | <a href="screenshots/12-artisan-test.png"><img src="screenshots/12-artisan-test.png" width="220"></a> |

### Tampilan Hello World

| `/hello` (closure) | `/hello-world` (controller + view) |
|---|---|
| <a href="screenshots/06-hello-closure.png"><img src="screenshots/06-hello-closure.png" width="420"></a> | <a href="screenshots/07-hello-world-controller-view.png"><img src="screenshots/07-hello-world-controller-view.png" width="420"></a> |
| **`/hello/Agil` (route parameter)** | **`/hello/<marquee>Agil` (di-escape)** |
| <a href="screenshots/08-hello-parameter-nama.png"><img src="screenshots/08-hello-parameter-nama.png" width="420"></a> | <a href="screenshots/09-hello-input-html-di-escape.png"><img src="screenshots/09-hello-input-html-di-escape.png" width="420"></a> |

### Hasil `php artisan test`

<a href="screenshots/12-artisan-test.png"><img src="screenshots/12-artisan-test.png" width="700"></a>

`ExampleTest` (Unit dan Feature) adalah test bawaan Laravel. Lima test lainnya di `HelloWorldTest` memeriksa:

| Test | Yang diperiksa |
|---|---|
| `halaman welcome bawaan laravel tampil` | `GET /` → 200 |
| `route closure mengembalikan teks hello world` | Isi response persis `Hello World` |
| `controller dan view menampilkan hello world` | View yang dipakai `hello`, data `nama = World` |
| `route parameter menyapa nama` | Data `nama = Agil` dari URL sampai ke view |
| `input html di url di escape oleh blade` | `<marquee>` muncul sebagai `&lt;marquee&gt;`, bukan tag HTML |

---

## 8. Cara Menjalankan

**Prasyarat:** PHP 8.3+ di `PATH` (extension `mbstring`, `openssl`, `pdo_sqlite`, `fileinfo`), Composer.

### Lewat terminal

```bash
cd TugasMinggu13/hello-world
composer install                 # hanya pertama kali (folder vendor/ tidak di-commit)
copy .env.example .env           # hanya pertama kali
php artisan key:generate         # hanya pertama kali
php artisan migrate              # buat database SQLite + tabel bawaan
php artisan serve --port=8000
```

Atau cukup jalankan **`jalankan.bat`**. Semua langkah di atas dikerjakan otomatis bila belum ada, lalu browser terbuka di `http://localhost:8000/hello-world`.

### Lewat Visual Studio

1. **File → Open → Folder...** → pilih `TugasMinggu13`.
2. Klik kanan folder di **Solution Explorer** → **1. Jalankan Laravel Hello World (localhost:8000)**.
3. Task lain: **2. Jalankan Test** dan **3. Lihat Daftar Route**.

| URL | Isi |
|---|---|
| `http://localhost:8000/` | Welcome page Laravel |
| `http://localhost:8000/hello` | Hello World (closure) |
| `http://localhost:8000/hello-world` | Hello World (controller + view) |
| `http://localhost:8000/hello/{nama}` | Hello {nama} |

---

## 9. Kesimpulan

Setup Laravel cukup dilakukan dengan satu perintah `composer create-project`. Composer langsung menyiapkan `.env`, `APP_KEY`, database SQLite, dan migrasi bawaan, sehingga aplikasi bisa dijalankan dengan `php artisan serve` tanpa konfigurasi tambahan. Hello World di Laravel bisa dibuat langsung dengan **route closure**, tetapi pola yang rapi adalah **Route → Controller → View Blade**: route hanya memetakan URL, controller menyiapkan data, dan view menampilkannya. Hal ini sesuai dengan jargon *clean code* Laravel. Dibandingkan CodeIgniter 4 dari minggu-minggu sebelumnya, konsep MVC-nya sama, tetapi Laravel menyediakan lebih banyak bawaan: Artisan untuk membuat file, Blade yang otomatis meng-escape output, dan PHPUnit yang siap dipakai untuk pengujian.

---

## 10. Referensi

- Materi PBKK: *PBKK-Laravel* (Fajar Baskoro)
- Laravel 13.x Documentation: [Installation](https://laravel.com/docs/13.x/installation), [Routing](https://laravel.com/docs/13.x/routing), [Controllers](https://laravel.com/docs/13.x/controllers), [Blade Templates](https://laravel.com/docs/13.x/blade), [HTTP Tests](https://laravel.com/docs/13.x/http-tests)
- [Composer: Getting Started](https://getcomposer.org/doc/00-intro.md)
