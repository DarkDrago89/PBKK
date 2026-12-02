<!doctype html>
<html lang="id">
<head>
    <?= $this->include('layouts/head') ?>
    <?= $this->renderSection('head') ?>
</head>
<body>
<?php $u = current_user(); ?>
<nav class="navbar navbar-expand-lg tk-navbar sticky-top">
    <div class="container">
        <a class="brand" href="<?= base_url('/') ?>"><span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav mx-auto gap-lg-1 my-3 my-lg-0">
                <li class="nav-item"><a class="nav-link <?= uri_string() === '' ? 'active' : '' ?>" href="<?= base_url('/') ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link <?= active_nav('events') ?>" href="<?= base_url('events') ?>">Event</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Kategori</a>
                    <ul class="dropdown-menu border-0 shadow">
                        <?php foreach (model(\App\Models\EventCategoryModel::class)->findAll() as $c): ?>
                            <li><a class="dropdown-item py-2" href="<?= base_url('events?category=' . $c['slug']) ?>"><i class="bi <?= esc($c['icon']) ?> me-2" style="color:<?= esc($c['color']) ?>"></i><?= esc($c['category_name']) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link" href="<?= base_url('/#cara-beli') ?>">Cara Beli</a></li>
                <?php if ($u && $u['role'] === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link <?= active_nav('customer/tickets') ?>" href="<?= base_url('customer/tickets') ?>">Tiket Saya</a></li>
                <?php endif ?>
            </ul>
            <?php if (! $u): ?>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('login') ?>" class="btn btn-outline-primary px-3">Masuk</a>
                    <a href="<?= base_url('register') ?>" class="btn btn-primary px-3">Daftar</a>
                </div>
            <?php else: ?>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-body" data-bs-toggle="dropdown">
                        <span class="avatar"><?= esc(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                        <span class="d-none d-xl-inline fw-semibold small"><?= esc($u['name']) ?></span>
                        <i class="bi bi-chevron-down small"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                        <li class="px-3 py-2 small"><div class="fw-bold"><?= esc($u['name']) ?></div><div class="text-muted"><?= role_label($u['role']) ?></div></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($u['role'] === 'customer'): ?>
                            <li><a class="dropdown-item" href="<?= base_url('customer') ?>"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('customer/bookings') ?>"><i class="bi bi-receipt me-2"></i>Pesanan Saya</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated me-2"></i>Tiket Saya</a></li>
                        <?php else: ?>
                            <li><a class="dropdown-item" href="<?= base_url(role_home($u['role'])) ?>"><i class="bi bi-speedometer2 me-2"></i>Panel <?= role_label($u['role']) ?></a></li>
                        <?php endif ?>
                        <li><a class="dropdown-item" href="<?= base_url('profile') ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= base_url('logout') ?>" method="post"><?= csrf_field() ?>
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php endif ?>
        </div>
    </div>
</nav>

<?= $this->include('partials/flash') ?>

<main>
    <?= $this->renderSection('content') ?>
</main>

<footer class="tk-footer mt-5 pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="brand mb-2" href="<?= base_url('/') ?>"><span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
                <p class="small mt-2 mb-0">Platform pemesanan & manajemen tiket online untuk seminar, konser, pendidikan, festival, dan kegiatan komunitas.</p>
            </div>
            <div class="col-6 col-lg-2">
                <div class="fw-bold text-white mb-2">Jelajahi</div>
                <ul class="list-unstyled small d-grid gap-1">
                    <li><a href="<?= base_url('events') ?>">Semua Event</a></li>
                    <li><a href="<?= base_url('events?sort=popular') ?>">Event Populer</a></li>
                    <li><a href="<?= base_url('events?price=free') ?>">Event Gratis</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <div class="fw-bold text-white mb-2">Untuk Penyelenggara</div>
                <ul class="list-unstyled small d-grid gap-1">
                    <li><a href="<?= base_url('login') ?>">Masuk Panel Organizer</a></li>
                    <li><a href="<?= base_url('officer') ?>">Aplikasi Check-in Petugas</a></li>
                </ul>
            </div>
            <div class="col-lg-3 small">
                <div class="fw-bold text-white mb-2">Pembayaran</div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['Virtual Account', 'QRIS', 'E-Wallet', 'Transfer Bank'] as $m): ?>
                        <span class="badge bg-light text-dark fw-semibold"><?= $m ?></span>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="small d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> TIKETIN · Latihan PBKK CodeIgniter 4</span>
            <span>Pembayaran menggunakan simulator <b>TiketPay Sandbox</b> (tanpa transaksi uang sungguhan)</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
