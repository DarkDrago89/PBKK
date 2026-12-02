<!doctype html>
<html lang="id">
<head>
    <?= $this->include('layouts/head') ?>
    <?= $this->renderSection('head') ?>
</head>
<body>
<?php
$u    = current_user();
$role = $u['role'];
$review = $role === 'admin' ? model(\App\Models\EventModel::class)->where('status', 'review')->countAllResults() : 0;
$menu = [];
if (in_array($role, ['admin', 'organizer'], true)) {
    $menu['Utama'] = [
        ['manage', 'bi-speedometer2', 'Dashboard', true],
        ['manage/events', 'bi-calendar-event', 'Kelola Event', false, $review ?: null],
        ['manage/bookings', 'bi-receipt', 'Pemesanan', false],
        ['manage/payments', 'bi-credit-card-2-front', 'Pembayaran', false],
        ['manage/reports', 'bi-file-earmark-bar-graph', 'Laporan', false],
    ];
    $menu['Lokasi Acara'] = [['officer', 'bi-qr-code-scan', 'Check-in / Scan QR', false]];
}
if ($role === 'admin') {
    $menu['Administrasi'] = [
        ['admin/users', 'bi-people', 'Pengguna & Role', false],
        ['admin/categories', 'bi-tags', 'Kategori Event', false],
        ['admin/payment-logs', 'bi-shield-check', 'Log Callback', false],
        ['admin/logs', 'bi-journal-text', 'Audit Log', false],
    ];
}
if ($role === 'officer') {
    $menu['Petugas'] = [['officer', 'bi-qr-code-scan', 'Check-in Acara', false]];
}
$menu['Akun'] = [['profile', 'bi-person-circle', 'Profil Saya', false], ['', 'bi-shop', 'Lihat Situs', true]];
?>
<div class="panel">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= base_url(role_home($role)) ?>"><span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <div class="px-2 mb-2">
            <span class="badge rounded-pill" style="background:#ffffff1a;color:#E0DCFF"><i class="bi bi-shield-lock me-1"></i><?= role_label($role) ?></span>
        </div>
        <?php foreach ($menu as $group => $items): ?>
            <div class="menu-title"><?= $group ?></div>
            <?php foreach ($items as $it): ?>
                <a class="item <?= $it[0] !== '' && active_nav($it[0], $it[3]) ? 'active' : '' ?>" href="<?= base_url($it[0]) ?>">
                    <i class="bi <?= $it[1] ?>"></i><?= $it[2] ?>
                    <?php if (! empty($it[4])): ?><span class="badge rounded-pill text-bg-warning"><?= $it[4] ?></span><?php endif ?>
                </a>
            <?php endforeach ?>
        <?php endforeach ?>
    </aside>

    <div class="panel-main">
        <header class="topbar d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('show')"><i class="bi bi-list"></i></button>
            <div class="flex-grow-1 min-w-0">
                <div class="small text-muted"><?= $this->renderSection('breadcrumb') ?: role_label($role) ?></div>
                <h1 class="page-title text-truncate"><?= esc($title ?? '') ?></h1>
            </div>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-body" data-bs-toggle="dropdown">
                    <span class="avatar"><?= esc(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                    <span class="d-none d-md-block small lh-sm"><b><?= esc($u['name']) ?></b><br><span class="text-muted"><?= esc($u['email']) ?></span></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                    <li><a class="dropdown-item" href="<?= base_url('profile') ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= base_url('logout') ?>" method="post"><?= csrf_field() ?>
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <?= view('partials/flash', ['flashContainer' => 'px-3 px-lg-4']) ?>

        <div class="panel-content">
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Konfirmasi aksi berisiko: <form data-confirm="...">
    document.addEventListener('submit', e => {
        const msg = e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
