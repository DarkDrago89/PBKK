<?php use App\Models\ETicketModel; ?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= view('customer/_nav', ['heading' => 'Tiket Saya']) ?>

<div class="container mt-4">
    <ul class="nav nav-pills mb-4">
        <li class="nav-item"><a class="nav-link <?= $tab === 'upcoming' ? 'active' : '' ?>" href="<?= base_url('customer/tickets') ?>">Akan Datang</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'past' ? 'active' : '' ?>" href="<?= base_url('customer/tickets?tab=past') ?>">Riwayat</a></li>
    </ul>

    <?php if (! $tickets): ?>
        <div class="card"><div class="empty"><i class="bi bi-ticket-perforated"></i><p class="mt-2">Belum ada tiket di sini.</p><a href="<?= base_url('events') ?>" class="btn btn-primary">Cari Event</a></div></div>
    <?php endif ?>

    <div class="row g-4">
        <?php foreach ($tickets as $t): ?>
            <div class="col-xl-6">
                <div class="eticket <?= $t['status'] !== 'valid' ? 'used' : '' ?>">
                    <div class="main">
                        <div class="band" style="background:<?= esc($t['category_color']) ?>"></div>
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="small fw-semibold" style="color:<?= esc($t['category_color']) ?>"><i class="bi <?= esc($t['category_icon']) ?>"></i> <?= esc($t['category_name']) ?></div>
                            <?= status_badge(ETicketModel::STATUS_LABELS, $t['status']) ?>
                        </div>
                        <h2 class="h5 fw-bold mt-1 mb-3"><?= esc($t['event_name']) ?></h2>
                        <dl class="kv row mb-0 small">
                            <dt class="col-6">Peserta</dt><dt class="col-6">Kategori</dt>
                            <dd class="col-6"><?= esc($t['attendee_name']) ?></dd><dd class="col-6"><?= esc($t['ticket_name']) ?></dd>
                            <dt class="col-6">Tanggal</dt><dt class="col-6">Waktu</dt>
                            <dd class="col-6"><?= tgl($t['event_date']) ?></dd><dd class="col-6"><?= jam($t['start_time']) ?>–<?= jam($t['end_time']) ?> WIB</dd>
                            <dt class="col-12">Lokasi</dt><dd class="col-12 mb-0"><?= esc($t['venue']) ?>, <?= esc($t['city']) ?></dd>
                        </dl>
                    </div>
                    <div class="stub">
                        <div class="qr-wrap mx-auto" style="width:150px">
                            <?php if ($t['qr']): ?>
                                <img src="<?= $t['qr'] ?>" alt="QR Code tiket <?= esc($t['ticket_code']) ?>" class="qr" style="width:150px;height:150px">
                            <?php else: ?>
                                <div class="d-grid bg-light rounded-3" style="width:150px;height:150px;place-items:center"><i class="bi bi-qr-code fs-1 text-muted"></i></div>
                            <?php endif ?>
                        </div>
                        <div class="mono fw-bold mt-2"><?= esc($t['ticket_code']) ?></div>
                        <?php if ($t['status'] === 'used'): ?><div class="small text-muted">Check-in <?= tgl($t['used_at'], false, true) ?></div><?php endif ?>
                        <div class="d-flex gap-1 justify-content-center mt-2">
                            <a href="<?= base_url('customer/tickets/' . $t['ticket_code']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                            <?php if ($t['status'] !== 'cancelled'): ?><a href="<?= base_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-primary"><i class="bi bi-download"></i> PDF</a><?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
