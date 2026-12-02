<div class="bg-white border-bottom">
    <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="small text-muted">Halo, <?= esc(current_user()['name']) ?> 👋</div>
            <h1 class="h4 fw-bold mb-0"><?= esc($heading) ?></h1>
        </div>
        <ul class="nav nav-pills small">
            <li class="nav-item"><a class="nav-link <?= active_nav('customer', true) ?>" href="<?= base_url('customer') ?>"><i class="bi bi-grid me-1"></i>Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?= active_nav('customer/bookings') ?>" href="<?= base_url('customer/bookings') ?>"><i class="bi bi-receipt me-1"></i>Pesanan</a></li>
            <li class="nav-item"><a class="nav-link <?= active_nav('customer/tickets') ?>" href="<?= base_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated me-1"></i>Tiket Saya</a></li>
            <li class="nav-item"><a class="nav-link <?= active_nav('profile') ?>" href="<?= base_url('profile') ?>"><i class="bi bi-person me-1"></i>Profil</a></li>
        </ul>
    </div>
</div>
