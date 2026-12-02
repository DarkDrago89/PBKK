<?php use App\Models\PaymentModel; $methods = config(\Config\Tiketin::class)->paymentMethods; ?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Transaksi<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="d-flex gap-2 overflow-auto mb-3">
    <a href="<?= base_url('manage/payments') ?>" class="cat-chip <?= $status === '' ? 'active' : '' ?>">Semua</a>
    <?php foreach (PaymentModel::STATUS_LABELS as $k => [$l]): ?><a href="<?= base_url('manage/payments?status=' . $k) ?>" class="cat-chip <?= $status === $k ? 'active' : '' ?>"><?= $l ?></a><?php endforeach ?>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-card table-hover align-middle small mb-0">
            <thead><tr><th>Referensi</th><th>Booking</th><th>Customer</th><th>Event</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Waktu</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="mono"><?= esc($p['payment_reference']) ?></td>
                    <td><a class="mono" href="<?= base_url('manage/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a></td>
                    <td><?= esc($p['customer_name']) ?></td>
                    <td class="text-truncate" style="max-width:200px"><?= esc($p['event_name']) ?></td>
                    <td><?= esc($methods[$p['payment_method']]['label'] ?? ($p['payment_method'] === 'free' ? 'Gratis' : $p['payment_method'])) ?></td>
                    <td class="text-end tabular"><?= rupiah($p['amount']) ?></td>
                    <td><?= status_badge(PaymentModel::STATUS_LABELS, $p['payment_status']) ?></td>
                    <td class="text-nowrap"><?= tgl($p['paid_at'] ?? $p['created_at'], false, true) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
