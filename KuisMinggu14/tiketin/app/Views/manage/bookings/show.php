<?php

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\PaymentModel;

$b = $booking;
$isAdmin = current_user()['role'] === 'admin';
$hasPendingPay = in_array('pending', array_column($payments, 'payment_status'), true);
?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('manage/bookings') ?>">Pemesanan</a> / <?= esc($b['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card mb-4">
            <div class="card-body d-flex flex-wrap gap-3 justify-content-between align-items-center">
                <div>
                    <div class="small text-muted">Kode Booking</div>
                    <div class="fs-4 fw-bold mono"><?= esc($b['booking_code']) ?></div>
                    <div class="small text-muted"><?= esc($b['event_name']) ?> · <?= tgl($b['event_date']) ?></div>
                </div>
                <div class="text-end">
                    <?= status_badge(BookingModel::STATUS_LABELS, $b['status']) ?>
                    <div class="fs-4 fw-bold tabular mt-1"><?= rupiah($b['total_amount']) ?></div>
                </div>
            </div>
            <?php if ($isAdmin && ($b['status'] === 'pending' && $hasPendingPay || $b['status'] === 'paid')): ?>
                <div class="card-footer bg-white d-flex flex-wrap gap-2">
                    <?php if ($b['status'] === 'pending' && $hasPendingPay): ?>
                        <form method="post" action="<?= base_url('manage/bookings/' . $b['booking_code'] . '/verify') ?>" data-confirm="Verifikasi pembayaran ini secara manual? E-ticket akan langsung terbit.">
                            <?= csrf_field() ?><button class="btn btn-success"><i class="bi bi-patch-check me-1"></i>Verifikasi Pembayaran Manual</button>
                        </form>
                    <?php endif ?>
                    <?php if ($b['status'] === 'paid'): ?>
                        <form method="post" action="<?= base_url('manage/bookings/' . $b['booking_code'] . '/refund') ?>" data-confirm="Refund booking ini? Semua tiket dibatalkan dan kuota dikembalikan.">
                            <?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-arrow-return-left me-1"></i>Refund</button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>

        <div class="card mb-4">
            <div class="card-header">Rincian Tiket</div>
            <table class="table table-card small mb-0">
                <thead><tr><th>Kategori</th><th class="text-center">Qty</th><th class="text-end">Harga satuan (snapshot)</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?></td><td class="text-center"><?= $it['quantity'] ?></td><td class="text-end tabular"><?= rupiah($it['unit_price']) ?></td><td class="text-end tabular"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?>
                <tr><td colspan="3" class="text-end text-muted">Biaya layanan</td><td class="text-end tabular"><?= rupiah($b['admin_fee']) ?></td></tr>
                <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end tabular fw-bold"><?= rupiah($b['total_amount']) ?></td></tr>
                </tbody>
            </table>
        </div>

        <div class="card mb-4">
            <div class="card-header">E-Ticket (<?= count($tickets) ?>)</div>
            <table class="table table-card align-middle small mb-0">
                <thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th><th>Check-in</th></tr></thead>
                <tbody>
                <?php foreach ($tickets as $t): ?><tr><td class="mono fw-semibold"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?><div class="text-muted"><?= esc($t['attendee_email']) ?></div></td><td><?= esc($t['ticket_name']) ?></td><td><?= status_badge(ETicketModel::STATUS_LABELS, $t['status']) ?></td><td><?= $t['used_at'] ? tgl($t['used_at'], false, true) : '-' ?></td></tr><?php endforeach ?>
                <?php if (! $tickets): ?><tr><td colspan="5" class="text-center text-muted py-3">E-ticket terbit setelah pembayaran terverifikasi.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header">Pemesan</div>
            <div class="card-body small">
                <div class="fw-bold"><?= esc($b['contact_name']) ?></div>
                <div><?= esc($b['contact_email']) ?> · <?= esc($b['contact_phone']) ?></div>
                <div class="text-muted mt-2">Akun: <?= esc($b['customer_name']) ?> (<?= esc($b['customer_email']) ?>)</div>
                <hr>
                <div>Dipesan: <?= tgl($b['booking_date'], false, true) ?></div>
                <div>Batas bayar: <?= tgl($b['expired_at'], false, true) ?></div>
                <?php if ($b['paid_at']): ?><div class="text-success">Lunas: <?= tgl($b['paid_at'], false, true) ?></div><?php endif ?>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">Percobaan Pembayaran</div>
            <ul class="list-group list-group-flush small">
                <?php foreach ($payments as $p): ?>
                    <li class="list-group-item"><div class="d-flex justify-content-between"><span class="mono"><?= esc($p['payment_reference']) ?></span><?= status_badge(PaymentModel::STATUS_LABELS, $p['payment_status']) ?></div>
                        <div class="text-muted"><?= esc($p['payment_method']) ?> · <?= rupiah($p['amount']) ?> · <?= tgl($p['created_at'], false, true) ?><?= $p['verified_by'] ? ' · verifikasi manual' : '' ?></div></li>
                <?php endforeach ?>
                <?php if (! $payments): ?><li class="list-group-item text-muted">Belum ada.</li><?php endif ?>
            </ul>
        </div>
        <?php if ($logs): ?>
            <div class="card">
                <div class="card-header">Log Callback Gateway</div>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($logs as $l): ?>
                        <li class="list-group-item"><i class="bi <?= $l['signature_valid'] ? 'bi-shield-check text-success' : 'bi-shield-x text-danger' ?>"></i> <?= esc($l['result']) ?><div class="text-muted mono"><?= esc($l['gateway_event_id']) ?> · <?= tgl($l['processed_at'], false, true) ?></div></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
