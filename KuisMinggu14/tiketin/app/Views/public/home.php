<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<section class="hero py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="hero-pill mb-3"><i class="bi bi-patch-check-fill"></i> Platform Tiket Event Terpercaya</span>
                <h1 class="mb-3">Temukan, Pesan, dan Nikmati Berbagai <span class="highlight">Event Favoritmu</span></h1>
                <p class="lead text-muted mb-4">Konser, seminar, workshop, festival, kelas, dan acara komunitas. Semua dalam satu platform. Pesan online, bayar instan, dan tunjukkan QR e-ticket di lokasi.</p>

                <form action="<?= base_url('events') ?>" method="get" class="search-box d-flex flex-column flex-md-row gap-2 mb-4" role="search">
                    <div class="d-flex align-items-center flex-grow-1 px-2">
                        <i class="bi bi-search text-muted"></i>
                        <input type="search" name="q" class="form-control" placeholder="Cari event, venue, atau kota..." aria-label="Cari event">
                    </div>
                    <select name="city" class="form-select" style="max-width:180px" aria-label="Kota">
                        <option value="">Semua kota</option>
                        <?php foreach ($cities as $c): ?><option><?= esc($c) ?></option><?php endforeach ?>
                    </select>
                    <button class="btn btn-primary px-4">Cari Event</button>
                </form>

                <div class="row g-3">
                    <div class="col-sm-4 feature"><i class="bi bi-lightning-charge"></i><div><b class="small">Cepat & Mudah</b><div class="small text-muted">Pesan dalam hitungan menit</div></div></div>
                    <div class="col-sm-4 feature"><i class="bi bi-shield-lock"></i><div><b class="small">Aman & Terpercaya</b><div class="small text-muted">Pembayaran terverifikasi</div></div></div>
                    <div class="col-sm-4 feature"><i class="bi bi-qr-code"></i><div><b class="small">E-Ticket QR</b><div class="small text-muted">Tanpa tiket fisik</div></div></div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-visual">
                    <div class="hero-ticket" style="background:linear-gradient(135deg,#DB2777,#7C3AED);right:30px;top:0;transform:rotate(6deg)">
                        <div class="small-caps text-white-50">Konser & Pertunjukan</div>
                        <div class="fw-bold fs-4 lh-sm mt-1">Music Fest 2026</div>
                        <div class="small mt-2 opacity-75"><i class="bi bi-geo-alt"></i> Jakarta</div>
                        <div class="perf"></div>
                        <div class="d-flex justify-content-between align-items-center"><span class="fw-bold">VIP</span><i class="bi bi-qr-code fs-1"></i></div>
                    </div>
                    <div class="hero-ticket" style="background:linear-gradient(135deg,#2563EB,#4F46E5);left:20px;top:110px;transform:rotate(-7deg)">
                        <div class="small-caps text-white-50">Seminar & Workshop</div>
                        <div class="fw-bold fs-4 lh-sm mt-1">Tech Conference 2026</div>
                        <div class="small mt-2 opacity-75"><i class="bi bi-geo-alt"></i> Tangerang</div>
                        <div class="perf"></div>
                        <div class="d-flex justify-content-between align-items-center"><span class="fw-bold">Pro Pass</span><i class="bi bi-qr-code fs-1"></i></div>
                    </div>
                    <div class="card position-absolute shadow" style="right:60px;bottom:0;width:230px">
                        <div class="card-body d-flex gap-3 align-items-center">
                            <span class="stat"><span class="ico bg-success-subtle text-success" style="width:42px;height:42px"><i class="bi bi-check2-circle"></i></span></span>
                            <div class="small"><b>Pembayaran Berhasil</b><div class="text-muted">E-ticket sudah terbit</div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div><div class="small-caps">Jenis Tiket</div><h2 class="h4 fw-bold mb-0">Jelajahi Kategori</h2></div>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $c): ?>
            <div class="col-6 col-md-4 col-lg">
                <a class="cat-tile card-hover" href="<?= base_url('events?category=' . $c['slug']) ?>">
                    <i class="bi <?= esc($c['icon']) ?>" style="background:<?= esc($c['color']) ?>"></i>
                    <b><?= esc($c['category_name']) ?></b>
                    <span class="small text-muted"><?= (int) $c['event_count'] ?> event</span>
                </a>
            </div>
        <?php endforeach ?>
    </div>
</section>

<section class="container mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div><div class="small-caps"><i class="bi bi-fire text-danger"></i> Paling banyak dibeli</div><h2 class="h4 fw-bold mb-0">Event Populer</h2></div>
        <a href="<?= base_url('events?sort=popular') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        <?php foreach ($popular as $e): ?>
            <div class="col-sm-6 col-lg-3"><?= view('partials/event_card', ['e' => $e]) ?></div>
        <?php endforeach ?>
    </div>
</section>

<section class="container mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div><div class="small-caps">Baru ditambahkan</div><h2 class="h4 fw-bold mb-0">Event Terbaru</h2></div>
        <a href="<?= base_url('events') ?>" class="btn btn-sm btn-outline-primary">Semua Event <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        <?php foreach ($latest as $e): ?>
            <div class="col-sm-6 col-lg-3"><?= view('partials/event_card', ['e' => $e]) ?></div>
        <?php endforeach ?>
    </div>
</section>

<section class="container mt-5" id="cara-beli">
    <div class="text-center mb-4">
        <div class="small-caps">Cara Beli</div>
        <h2 class="h4 fw-bold">Dari mencari event sampai masuk venue</h2>
    </div>
    <div class="row g-3">
        <?php foreach ([
            ['bi-search', 'Cari Event', 'Jelajahi event berdasarkan kategori, kota, atau tanggal.'],
            ['bi-ticket', 'Pilih Tiket', 'Pilih kategori tiket (Early Bird, Regular, VIP) dan jumlahnya.'],
            ['bi-person-vcard', 'Checkout', 'Isi data pemesan & peserta. Tiket direservasi 15 menit.'],
            ['bi-wallet2', 'Bayar', 'Virtual Account, QRIS, e-wallet, atau transfer bank.'],
            ['bi-patch-check', 'Verifikasi', 'Sistem memverifikasi pembayaran secara otomatis.'],
            ['bi-qr-code', 'Terima E-Ticket', 'E-ticket ber-QR terbit, unduh PDF, tunjukkan di lokasi.'],
        ] as $i => [$ic, $t, $d]): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="step">
                    <div class="d-flex justify-content-between align-items-center mb-2"><span class="num"><?= $i + 1 ?></span><i class="bi <?= $ic ?> fs-4 text-primary"></i></div>
                    <b class="small"><?= $t ?></b>
                    <div class="small text-muted mt-1"><?= $d ?></div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>

<section class="container mt-5">
    <div class="rounded-4 p-4 p-lg-5 text-white d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3" style="background:var(--tk-gradient)">
        <div>
            <h2 class="h3 fw-bold text-white mb-1">Punya acara? Jual tiketnya di TIKETIN.</h2>
            <p class="mb-0 opacity-75">Kelola kategori tiket & kuota, pantau penjualan, dan validasi peserta dengan scan QR.</p>
        </div>
        <a href="<?= base_url('login') ?>" class="btn btn-accent btn-lg px-4">Masuk sebagai Organizer</a>
    </div>
</section>

<?= $this->endSection() ?>
