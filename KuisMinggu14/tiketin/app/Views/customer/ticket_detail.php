<?php use App\Models\ETicketModel; $t = $ticket; ?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<div class="container mt-4" style="max-width:860px">
    <a href="<?= base_url('customer/tickets') ?>" class="small"><i class="bi bi-arrow-left"></i> Tiket Saya</a>
    <div class="eticket mt-3 <?= $t['status'] !== 'valid' ? 'used' : '' ?>">
        <div class="main p-4">
            <div class="band" style="background:<?= esc($t['category_color']) ?>"></div>
            <div class="d-flex justify-content-between">
                <span class="brand fs-5"><span class="brand-mark" style="width:30px;height:30px"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</span>
                <?= status_badge(ETicketModel::STATUS_LABELS, $t['status']) ?>
            </div>
            <div class="small fw-semibold mt-3" style="color:<?= esc($t['category_color']) ?>"><?= esc($t['category_name']) ?></div>
            <h1 class="h3 fw-bold mb-4"><?= esc($t['event_name']) ?></h1>
            <dl class="kv row mb-0">
                <dt class="col-sm-6">Nama Peserta</dt><dt class="col-sm-6 d-none d-sm-block">Kategori Tiket</dt>
                <dd class="col-sm-6"><?= esc($t['attendee_name']) ?></dd><dd class="col-sm-6"><?= esc($t['ticket_name']) ?></dd>
                <dt class="col-sm-6">Tanggal</dt><dt class="col-sm-6 d-none d-sm-block">Waktu</dt>
                <dd class="col-sm-6"><?= tgl($t['event_date']) ?></dd><dd class="col-sm-6"><?= jam($t['start_time']) ?> – <?= jam($t['end_time']) ?> WIB</dd>
                <dt class="col-12">Lokasi</dt><dd class="col-12"><?= esc($t['venue']) ?> · <?= esc($t['address']) ?>, <?= esc($t['city']) ?></dd>
                <dt class="col-sm-6">No. Tiket</dt><dt class="col-sm-6 d-none d-sm-block">No. Booking</dt>
                <dd class="col-sm-6 mono"><?= esc($t['ticket_code']) ?></dd><dd class="col-sm-6 mono"><?= esc($t['booking_code']) ?></dd>
            </dl>
        </div>
        <div class="stub" style="width:260px">
            <div class="small-caps mb-2">Tunjukkan saat masuk</div>
            <div class="qr-wrap mx-auto" style="width:200px"><img src="<?= $t['qr'] ?>" alt="QR Code" style="width:200px;height:200px"></div>
            <div class="mono fw-bold fs-5 mt-2"><?= esc($t['ticket_code']) ?></div>
            <?php if ($t['status'] === 'used'): ?><div class="small text-muted">Check-in pada <?= tgl($t['used_at'], false, true) ?></div><?php endif ?>
            <a href="<?= base_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-primary w-100 mt-3"><i class="bi bi-download"></i> Unduh PDF</a>
        </div>
    </div>
    <div class="alert alert-light border mt-4 small"><i class="bi bi-shield-lock me-1"></i>QR Code berisi token acak yang diverifikasi di server. Jangan bagikan tangkapan layar tiket. Siapa pun yang memindai lebih dulu dianggap pemilik tiket.</div>
</div>
<?= $this->endSection() ?>
