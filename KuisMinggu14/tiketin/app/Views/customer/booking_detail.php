<?php

use App\Models\BookingModel;
use App\Models\PaymentModel;

$b = $booking;
$step = match ($b['status']) { 'pending' => 3, 'paid', 'refunded' => 4, default => 2 };
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<div class="container mt-4">
    <div class="stepper mb-3">
        <span class="s done"><b>1</b>Pilih Tiket</span><span class="line"></span>
        <span class="s done"><b>2</b>Data Pemesan</span><span class="line"></span>
        <span class="s <?= $step === 3 ? 'now' : ($step > 3 ? 'done' : '') ?>"><b>3</b>Pembayaran</span><span class="line"></span>
        <span class="s <?= $step === 4 ? 'now' : '' ?>"><b>4</b>E-Ticket</span>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <a href="<?= base_url('customer/bookings') ?>" class="small"><i class="bi bi-arrow-left"></i> Pesanan Saya</a>
            <h1 class="h3 fw-bold mb-0 mt-1">Booking <span class="mono"><?= esc($b['booking_code']) ?></span></h1>
        </div>
        <?= status_badge(BookingModel::STATUS_LABELS, $b['status']) ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <?php if ($b['status'] === 'pending'): ?>
                <div class="card border-warning mb-4">
                    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
                        <i class="bi bi-alarm fs-1 text-warning"></i>
                        <div class="flex-grow-1">
                            <div class="fw-bold">Selesaikan pembayaran sebelum</div>
                            <div class="small text-muted"><?= tgl($b['expired_at'], true, true) ?> WIB. Jika lewat, booking otomatis dibatalkan dan tiket dilepas.</div>
                        </div>
                        <div class="text-center"><div class="small text-muted">Sisa waktu</div><div class="countdown fs-2 text-warning" data-deadline="<?= strtotime($b['expired_at']) * 1000 ?>" data-reload="1">--:--</div></div>
                    </div>
                </div>

                <form action="<?= base_url('customer/bookings/' . $b['booking_code'] . '/pay') ?>" method="post" class="card mb-4">
                    <?= csrf_field() ?>
                    <div class="card-header"><i class="bi bi-wallet2 me-1"></i>Pilih Metode Pembayaran</div>
                    <div class="card-body">
                        <?php $groups = []; foreach ($methods as $k => $m) { $groups[$m['group']][$k] = $m; } ?>
                        <?php foreach ($groups as $g => $ms): ?>
                            <div class="small-caps mt-2 mb-2"><?= esc($g) ?></div>
                            <div class="row g-2">
                                <?php foreach ($ms as $k => $m): ?>
                                    <div class="col-md-6">
                                        <label class="pay-method">
                                            <input class="form-check-input mt-0" type="radio" name="method" value="<?= $k ?>" required>
                                            <i class="bi <?= $m['icon'] ?> fs-5 text-primary"></i><span class="fw-semibold small"><?= esc($m['label']) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        <?php endforeach ?>
                        <button class="btn btn-primary btn-lg w-100 mt-4">Bayar <?= rupiah($b['total_amount']) ?></button>
                        <div class="small text-muted text-center mt-2"><i class="bi bi-shield-lock"></i> Diproses oleh payment gateway (TiketPay Sandbox)</div>
                    </div>
                </form>
                <form action="<?= base_url('customer/bookings/' . $b['booking_code'] . '/cancel') ?>" method="post" onsubmit="return confirm('Batalkan booking ini? Tiket akan dikembalikan ke stok.')">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Batalkan booking</button>
                </form>
            <?php elseif ($tickets): ?>
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-qr-code me-1"></i>E-Ticket (<?= count($tickets) ?>)</span><a href="<?= base_url('customer/tickets') ?>" class="small">Tiket Saya</a></div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($tickets as $t): ?>
                            <div class="list-group-item d-flex flex-wrap align-items-center gap-3 py-3">
                                <i class="bi bi-ticket-perforated fs-3 text-primary"></i>
                                <div class="flex-grow-1">
                                    <div class="fw-bold"><?= esc($t['attendee_name']) ?></div>
                                    <div class="small text-muted"><span class="mono"><?= esc($t['ticket_code']) ?></span> · <?= esc($t['ticket_name']) ?></div>
                                </div>
                                <?= status_badge(\App\Models\ETicketModel::STATUS_LABELS, $t['status']) ?>
                                <?php if ($t['status'] !== 'cancelled'): ?>
                                    <a href="<?= base_url('customer/tickets/' . $t['ticket_code']) ?>" class="btn btn-sm btn-outline-primary">Lihat QR</a>
                                    <a href="<?= base_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-primary"><i class="bi bi-download"></i> PDF</a>
                                <?php endif ?>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card mb-4"><div class="empty"><i class="bi bi-x-octagon"></i><p class="mt-2 mb-0">Booking ini <?= esc(strtolower(BookingModel::STATUS_LABELS[$b['status']][0])) ?>. Tiket yang direservasi sudah dikembalikan ke stok.</p>
                    <a href="<?= base_url('events/' . $b['event_slug']) ?>" class="btn btn-primary mt-3">Pesan lagi</a></div></div>
            <?php endif ?>

            <?php if ($payments): ?>
                <div class="card">
                    <div class="card-header">Riwayat Pembayaran</div>
                    <div class="table-responsive">
                        <table class="table table-card align-middle small">
                            <thead><tr><th>Referensi</th><th>Metode</th><th>Status</th><th>Waktu</th></tr></thead>
                            <tbody>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td class="mono"><?= esc($p['payment_reference']) ?></td>
                                    <td><?= esc($methods[$p['payment_method']]['label'] ?? ($p['payment_method'] === 'free' ? 'Gratis' : $p['payment_method'])) ?></td>
                                    <td><?= status_badge(PaymentModel::STATUS_LABELS, $p['payment_status']) ?></td>
                                    <td><?= tgl($p['paid_at'] ?? $p['created_at'], false, true) ?>
                                        <?php if ($p['payment_status'] === 'pending' && $b['status'] === 'pending'): ?>
                                            <a href="<?= base_url('sandbox/pay/' . $p['payment_reference']) ?>" class="ms-1">Lanjutkan</a>
                                        <?php endif ?></td>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif ?>
        </div>

        <div class="col-lg-5">
            <div class="card sticky-summary">
                <div class="card-body">
                    <div class="d-flex gap-3 mb-3">
                        <div style="width:110px;flex:none"><?= view('partials/poster', ['e' => $b, 'chip' => false]) ?></div>
                        <div><a href="<?= base_url('events/' . $b['event_slug']) ?>" class="fw-bold text-body"><?= esc($b['event_name']) ?></a>
                            <div class="small text-muted"><?= tgl($b['event_date']) ?> · <?= jam($b['start_time']) ?> WIB<br><?= esc($b['venue']) ?>, <?= esc($b['city']) ?></div></div>
                    </div>
                    <dl class="kv row small mb-0">
                        <dt class="col-5">Pemesan</dt><dd class="col-7"><?= esc($b['contact_name']) ?></dd>
                        <dt class="col-5">Kontak</dt><dd class="col-7"><?= esc($b['contact_email']) ?><br><?= esc($b['contact_phone']) ?></dd>
                        <dt class="col-5">Tanggal pesan</dt><dd class="col-7"><?= tgl($b['booking_date'], false, true) ?></dd>
                    </dl>
                    <div class="small-caps mt-2 mb-1">Rincian</div>
                    <?php foreach ($items as $it): ?>
                        <div class="summary-row"><span><?= esc($it['ticket_name']) ?> × <?= $it['quantity'] ?> <span class="text-muted">(@<?= rupiah($it['unit_price']) ?>)</span></span><span class="tabular"><?= rupiah($it['subtotal']) ?></span></div>
                    <?php endforeach ?>
                    <div class="summary-row text-muted"><span>Biaya layanan</span><span class="tabular"><?= rupiah($b['admin_fee']) ?></span></div>
                    <div class="summary-row summary-total"><span>Total</span><span class="text-primary tabular"><?= rupiah($b['total_amount']) ?></span></div>
                    <?php if ($b['paid_at']): ?><div class="small text-success mt-2"><i class="bi bi-check-circle-fill"></i> Lunas pada <?= tgl($b['paid_at'], false, true) ?></div><?php endif ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('partials/countdown_js') ?><?= $this->endSection() ?>
