<?php use App\Models\BookingModel; ?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Transaksi<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <div class="d-flex gap-2 overflow-auto">
        <a href="<?= base_url('manage/bookings') ?>" class="cat-chip <?= $status === '' ? 'active' : '' ?>">Semua</a>
        <?php foreach (BookingModel::STATUS_LABELS as $k => [$l]): ?><a href="<?= base_url('manage/bookings?status=' . $k) ?>" class="cat-chip <?= $status === $k ? 'active' : '' ?>"><?= $l ?></a><?php endforeach ?>
    </div>
    <form method="get" class="d-flex gap-2"><input type="hidden" name="status" value="<?= esc($status) ?>"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Kode booking / customer / event"></form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-card table-hover align-middle small mb-0">
            <thead><tr><th>Booking</th><th>Customer</th><th>Event</th><th class="text-center">Tiket</th><th class="text-end">Total</th><th>Status</th><th>Batas / Lunas</th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><a class="mono fw-semibold" href="<?= base_url('manage/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a><div class="text-muted"><?= tgl($b['booking_date'], false, true) ?></div></td>
                    <td><?= esc($b['customer_name']) ?><div class="text-muted"><?= esc($b['customer_email']) ?></div></td>
                    <td style="max-width:220px" class="text-truncate"><?= esc($b['event_name']) ?></td>
                    <td class="text-center"><?= $b['ticket_qty'] ?></td>
                    <td class="text-end tabular fw-semibold"><?= rupiah($b['total_amount']) ?></td>
                    <td><?= status_badge(BookingModel::STATUS_LABELS, $b['status']) ?></td>
                    <td class="text-nowrap"><?= $b['status'] === 'pending' ? '<span class="text-warning">s.d. ' . tgl($b['expired_at'], false, true) . '</span>' : tgl($b['paid_at'], false, true) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $bookings): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
