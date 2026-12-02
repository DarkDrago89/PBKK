<?php use App\Models\ETicketModel; ?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('manage/events/' . $event['id']) ?>"><?= esc($event['event_name']) ?></a> / Peserta<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="row g-3 mb-4">
    <?php foreach ([['Tiket terbit', $attendance['issued'], '#5B21B6'], ['Sudah hadir', $attendance['checked_in'], '#059669'], ['Belum hadir', $attendance['remaining'], '#D97706'], ['Scan ditolak', $attendance['rejected'], '#DC2626']] as [$l, $v, $c]): ?>
        <div class="col-6 col-lg-3"><div class="card stat"><div class="small text-muted"><?= $l ?></div><div class="val" style="color:<?= $c ?>"><?= $v ?></div></div></div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Daftar Peserta (<?= count($participants) ?>) · Kehadiran <?= $attendance['rate'] ?>%</span>
        <div class="d-flex gap-2">
            <form method="get"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" placeholder="Cari nama / kode tiket"></form>
            <a href="<?= base_url('manage/reports/participants/xlsx?event_id=' . $event['id']) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            <a href="<?= base_url('manage/reports/attendance/pdf?event_id=' . $event['id']) ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-card table-hover align-middle small mb-0">
            <thead><tr><th>Kode Tiket</th><th>Peserta</th><th>Kategori</th><th>Booking</th><th>Status</th><th>Check-in</th></tr></thead>
            <tbody>
            <?php foreach ($participants as $p): ?>
                <tr>
                    <td class="mono fw-semibold"><?= esc($p['ticket_code']) ?></td>
                    <td><b><?= esc($p['attendee_name']) ?></b><div class="text-muted"><?= esc($p['attendee_email']) ?></div></td>
                    <td><?= esc($p['ticket_name']) ?></td>
                    <td><a class="mono" href="<?= base_url('manage/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a></td>
                    <td><?= status_badge(ETicketModel::STATUS_LABELS, $p['status']) ?></td>
                    <td><?= $p['used_at'] ? tgl($p['used_at'], false, true) : '<span class="text-muted">-</span>' ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $participants): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada peserta.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
