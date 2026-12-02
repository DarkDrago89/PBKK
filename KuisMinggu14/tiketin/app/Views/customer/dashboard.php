<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= view('customer/_nav', ['heading' => 'Dashboard Saya']) ?>

<div class="container mt-4">
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Tiket aktif', $stats['tickets'], 'bi-ticket-perforated', '#5B21B6', 'customer/tickets'],
            ['Menunggu bayar', $stats['pending'], 'bi-hourglass-split', '#D97706', 'customer/bookings?status=pending'],
            ['Pesanan lunas', $stats['paid'], 'bi-bag-check', '#059669', 'customer/bookings?status=paid'],
            ['Total belanja', rupiah($stats['spent']), 'bi-wallet2', '#2563EB', 'customer/bookings'],
        ] as [$l, $v, $ic, $c, $href]): ?>
            <div class="col-6 col-lg-3">
                <a href="<?= base_url($href) ?>" class="card card-hover stat d-flex flex-row align-items-center gap-3 text-decoration-none">
                    <span class="ico" style="background:<?= $c ?>1a;color:<?= $c ?>"><i class="bi <?= $ic ?>"></i></span>
                    <div><div class="small text-muted"><?= $l ?></div><div class="val"><?= $v ?></div></div>
                </a>
            </div>
        <?php endforeach ?>
    </div>

    <?php foreach ($pendingBookings as $b): ?>
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-3">
            <i class="bi bi-alarm fs-4"></i>
            <div class="flex-grow-1"><b><?= esc($b['booking_code']) ?></b> · <?= esc($b['event_name']) ?> menunggu pembayaran <b><?= rupiah($b['total_amount']) ?></b>.
                Batas: <span class="countdown" data-deadline="<?= strtotime($b['expired_at']) * 1000 ?>">--:--</span></div>
            <a href="<?= base_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-dark">Bayar Sekarang</a>
        </div>
    <?php endforeach ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Event yang akan kamu hadiri</span><a href="<?= base_url('customer/tickets') ?>" class="small">Semua tiket</a></div>
                <div class="list-group list-group-flush">
                    <?php if (! $nextTickets): ?>
                        <div class="empty"><i class="bi bi-ticket"></i><p class="mt-2">Belum ada tiket aktif. <a href="<?= base_url('events') ?>">Cari event</a></p></div>
                    <?php endif ?>
                    <?php foreach ($nextTickets as $t): ?>
                        <a href="<?= base_url('customer/tickets/' . $t['ticket_code']) ?>" class="list-group-item list-group-item-action d-flex gap-3 align-items-center py-3">
                            <span class="ico rounded-3 d-grid text-white" style="width:48px;height:48px;place-items:center;background:<?= esc($t['category_color']) ?>"><i class="bi <?= esc($t['category_icon']) ?>"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate"><?= esc($t['event_name']) ?></div>
                                <div class="small text-muted"><?= tgl($t['event_date']) ?> · <?= jam($t['start_time']) ?> · <?= esc($t['ticket_name']) ?> · <?= esc($t['attendee_name']) ?></div>
                            </div>
                            <?php if ($t['event_date'] === date('Y-m-d')): ?><span class="badge text-bg-danger">Hari ini</span><?php endif ?>
                            <i class="bi bi-qr-code fs-4 text-primary"></i>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Rekomendasi untukmu</div>
                <div class="card-body d-grid gap-3">
                    <?php foreach ($recommended as $e): ?>
                        <a href="<?= base_url('events/' . $e['slug']) ?>" class="d-flex gap-3 text-decoration-none text-body">
                            <div style="width:110px;flex:none"><?= view('partials/poster', ['e' => $e, 'chip' => false]) ?></div>
                            <div class="min-w-0"><div class="fw-bold small"><?= esc($e['event_name']) ?></div><div class="small text-muted"><?= tgl($e['event_date']) ?></div><div class="price small"><?= rupiah($e['min_price'], true) ?></div></div>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('partials/countdown_js') ?><?= $this->endSection() ?>
