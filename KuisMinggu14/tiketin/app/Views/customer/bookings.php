<?php use App\Models\BookingModel; ?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= view('customer/_nav', ['heading' => 'Pesanan Saya']) ?>

<div class="container mt-4">
    <div class="d-flex gap-2 overflow-auto mb-3">
        <a href="<?= base_url('customer/bookings') ?>" class="cat-chip <?= $status === '' ? 'active' : '' ?>">Semua</a>
        <?php foreach (BookingModel::STATUS_LABELS as $k => [$l]): ?>
            <a href="<?= base_url('customer/bookings?status=' . $k) ?>" class="cat-chip <?= $status === $k ? 'active' : '' ?>"><?= $l ?></a>
        <?php endforeach ?>
    </div>

    <?php if (! $bookings): ?>
        <div class="card"><div class="empty"><i class="bi bi-receipt"></i><p class="mt-2">Belum ada pesanan.</p><a href="<?= base_url('events') ?>" class="btn btn-primary">Cari Event</a></div></div>
    <?php endif ?>

    <div class="d-grid gap-3">
        <?php foreach ($bookings as $b): ?>
            <a href="<?= base_url('customer/bookings/' . $b['booking_code']) ?>" class="card card-hover text-decoration-none text-body">
                <div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <span class="rounded-3 d-grid text-white flex-none" style="width:52px;height:52px;place-items:center;background:<?= esc($b['category_color']) ?>"><i class="bi <?= esc($b['category_icon']) ?> fs-4"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="small text-muted mono"><?= esc($b['booking_code']) ?> · <?= tgl($b['booking_date'], false, true) ?></div>
                        <div class="fw-bold text-truncate"><?= esc($b['event_name']) ?></div>
                        <div class="small text-muted"><?= tgl($b['event_date']) ?> · <?= (int) $b['ticket_qty'] ?> tiket</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold tabular"><?= rupiah($b['total_amount']) ?></div>
                        <?= status_badge(BookingModel::STATUS_LABELS, $b['status']) ?>
                        <?php if ($b['status'] === 'pending'): ?><div class="small text-warning mt-1"><i class="bi bi-alarm"></i> <span class="countdown" data-deadline="<?= strtotime($b['expired_at']) * 1000 ?>">--:--</span></div><?php endif ?>
                    </div>
                </div>
            </a>
        <?php endforeach ?>
    </div>
    <div class="mt-4"><?= $pager->links() ?></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('partials/countdown_js') ?><?= $this->endSection() ?>
