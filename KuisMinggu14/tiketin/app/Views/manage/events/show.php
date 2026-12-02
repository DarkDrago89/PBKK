<?php

use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

$e       = $event;
$isAdmin = current_user()['role'] === 'admin';
$dt      = static fn (?string $v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
$statusBtn = static fn (string $action, string $label, string $cls, string $icon) => '<form method="post" action="' . base_url('manage/events/' . $e['id'] . '/status') . '" class="d-inline">'
    . csrf_field() . '<input type="hidden" name="action" value="' . $action . '"><button class="btn ' . $cls . '"><i class="bi ' . $icon . ' me-1"></i>' . $label . '</button></form>';
?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('manage/events') ?>">Kelola Event</a> / Detail<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <div style="width:150px" class="flex-none"><?= view('partials/poster', ['e' => $e, 'chip' => false]) ?></div>
        <div class="flex-grow-1">
            <div class="d-flex gap-2 align-items-center mb-1"><?= status_badge(EventModel::STATUS_LABELS, $e['status']) ?><span class="small text-muted"><?= esc($e['category_name']) ?></span></div>
            <div class="small text-muted"><i class="bi bi-calendar3"></i> <?= tgl($e['event_date']) ?>, <?= jam($e['start_time']) ?>–<?= jam($e['end_time']) ?> · <i class="bi bi-geo-alt"></i> <?= esc($e['venue']) ?>, <?= esc($e['city']) ?></div>
            <div class="small text-muted"><i class="bi bi-person-badge"></i> <?= esc($e['organizer_org'] ?: $e['organizer_name']) ?></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($e['status'] === 'draft'): ?>
                <?= $isAdmin || ! $requireApproval ? $statusBtn('publish', 'Publikasikan', 'btn-success', 'bi-megaphone') : $statusBtn('submit', 'Ajukan Publikasi', 'btn-primary', 'bi-send') ?>
            <?php elseif ($e['status'] === 'review'): ?>
                <?php if ($isAdmin): ?>
                    <?= $statusBtn('publish', 'Setujui & Publikasikan', 'btn-success', 'bi-check2-circle') ?>
                    <?= $statusBtn('reject', 'Kembalikan', 'btn-outline-danger', 'bi-arrow-counterclockwise') ?>
                <?php else: ?>
                    <span class="badge text-bg-warning p-2"><i class="bi bi-hourglass-split"></i> Menunggu persetujuan admin</span>
                <?php endif ?>
            <?php elseif ($e['status'] === 'published'): ?>
                <a href="<?= base_url('events/' . $e['slug']) ?>" target="_blank" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat Halaman</a>
                <?= $statusBtn('unpublish', 'Tarik', 'btn-light border', 'bi-eye-slash') ?>
            <?php endif ?>
            <?php if ($e['status'] !== 'archived'): ?>
                <?= $statusBtn('archive', 'Arsipkan', 'btn-light border', 'bi-archive') ?>
            <?php else: ?>
                <?= $statusBtn('restore', 'Pulihkan', 'btn-light border', 'bi-arrow-counterclockwise') ?>
            <?php endif ?>
            <a href="<?= base_url('manage/events/' . $e['id'] . '/edit') ?>" class="btn btn-light border"><i class="bi bi-pencil"></i></a>
            <?php if ($e['status'] !== 'published'): ?>
                <a href="<?= base_url('events/' . $e['slug']) ?>" target="_blank" class="btn btn-light border" title="Pratinjau"><i class="bi bi-eye"></i></a>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Tiket terjual', $e['total_sold'] . ' / ' . $e['total_quota'], 'bi-ticket-perforated', '#5B21B6'],
        ['Sisa tersedia', $e['total_available'], 'bi-box-seam', '#2563EB'],
        ['Pendapatan', rupiah(array_sum(array_map(static fn ($t) => $t['sold_qty'] * $t['price'], $tickets))), 'bi-cash-coin', '#059669'],
        ['Kehadiran', $attendance['checked_in'] . ' / ' . $attendance['issued'] . ' (' . $attendance['rate'] . '%)', 'bi-person-check', '#DB2777'],
    ] as [$l, $v, $ic, $c]): ?>
        <div class="col-sm-6 col-xl-3"><div class="card stat d-flex flex-row gap-3 align-items-center h-100"><span class="ico" style="background:<?= $c ?>1a;color:<?= $c ?>"><i class="bi <?= $ic ?>"></i></span><div><div class="small text-muted"><?= $l ?></div><div class="val fs-5 tabular"><?= $v ?></div></div></div></div>
    <?php endforeach ?>
</div>

<div class="card mb-4" id="tiket">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tags me-1"></i>Kategori Tiket</span>
        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addTicket"><i class="bi bi-plus-lg"></i> Tambah Kategori</button>
    </div>
    <div class="collapse <?= ! $tickets || session()->getFlashdata('errors') ? 'show' : '' ?>" id="addTicket">
        <form action="<?= base_url('manage/events/' . $e['id'] . '/tickets') ?>" method="post" class="card-body border-bottom bg-light-subtle row g-2">
            <?= csrf_field() ?>
            <?= view('manage/events/_ticket_fields', ['t' => null, 'e' => $e, 'dt' => $dt]) ?>
            <div class="col-12"><button class="btn btn-primary">Simpan Kategori Tiket</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-card align-middle mb-0">
            <thead><tr><th>Kategori</th><th class="text-end">Harga</th><th>Kuota & Stok</th><th>Periode Jual</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): [$open, $label] = TicketCategoryModel::saleState($t); $avail = TicketCategoryModel::available($t); ?>
                <tr>
                    <td><b><?= esc($t['ticket_name']) ?></b><div class="small text-muted"><?= esc($t['description'] ?? '') ?> · maks <?= $t['max_per_order'] ?>/pesanan</div></td>
                    <td class="text-end tabular fw-semibold"><?= rupiah($t['price'], true) ?></td>
                    <td class="small" style="min-width:170px">
                        Terjual <b><?= $t['sold_qty'] ?></b> · Reservasi <b><?= $t['reserved_qty'] ?></b> · Sisa <b><?= $avail ?></b> / <?= $t['quota'] ?>
                        <div class="progress mt-1"><div class="progress-bar" style="width:<?= $t['quota'] ? round($t['sold_qty'] / $t['quota'] * 100) : 0 ?>%"></div></div>
                    </td>
                    <td class="small text-nowrap"><?= tgl($t['sale_start'], false, true) ?><br>s.d. <?= tgl($t['sale_end'], false, true) ?></td>
                    <td><span class="badge <?= $open ? 'text-bg-success' : 'text-bg-light border' ?>"><?= esc($label) ?></span></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#editTicket<?= $t['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <form action="<?= base_url('manage/tickets/' . $t['id']) ?>" method="post" class="d-inline" data-confirm="Hapus kategori tiket <?= esc($t['ticket_name']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $tickets): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada kategori tiket. Contoh: Early Bird, Regular, VIP.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($tickets as $t): ?>
    <div class="modal fade" id="editTicket<?= $t['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-lg"><form action="<?= base_url('manage/tickets/' . $t['id']) ?>" method="post" class="modal-content">
            <?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
            <div class="modal-header"><h5 class="modal-title">Edit Tiket <?= esc($t['ticket_name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2"><?= view('manage/events/_ticket_fields', ['t' => $t, 'e' => $e, 'dt' => $dt]) ?></div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form></div>
    </div>
<?php endforeach ?>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Pemesanan Terbaru</span><a href="<?= base_url('manage/events/' . $e['id'] . '/participants') ?>" class="small fw-normal">Daftar peserta & kehadiran →</a></div>
            <div class="table-responsive">
                <table class="table table-card align-middle small mb-0">
                    <thead><tr><th>Booking</th><th>Customer</th><th>Tiket</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr><td><a class="mono" href="<?= base_url('manage/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td><td><?= esc($b['customer_name']) ?></td><td><?= $b['ticket_qty'] ?></td><td class="text-end tabular"><?= rupiah($b['total_amount']) ?></td><td><?= status_badge(BookingModel::STATUS_LABELS, $b['status']) ?></td></tr>
                    <?php endforeach ?>
                    <?php if (! $bookings): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada pemesanan.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-badge me-1"></i>Ticket Officer Bertugas</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($officers as $o): ?>
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <span class="avatar"><?= esc(mb_substr($o['name'], 0, 1)) ?></span>
                        <div class="flex-grow-1 small"><b><?= esc($o['name']) ?></b><div class="text-muted"><?= esc($o['email']) ?></div></div>
                        <form method="post" action="<?= base_url('manage/events/' . $e['id'] . '/officers/' . $o['officer_id']) ?>" data-confirm="Cabut penugasan <?= esc($o['name']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light border text-danger"><i class="bi bi-x-lg"></i></button>
                        </form>
                    </li>
                <?php endforeach ?>
                <?php if (! $officers): ?><li class="list-group-item small text-muted">Belum ada petugas. Admin/organizer tetap bisa melakukan check-in.</li><?php endif ?>
            </ul>
            <div class="card-body">
                <form method="post" action="<?= base_url('manage/events/' . $e['id'] . '/officers') ?>" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <select name="officer_id" class="form-select form-select-sm" aria-label="Pilih officer">
                        <option value="">Tugaskan ticket officer...</option>
                        <?php foreach ($allOfficers as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['name']) ?></option><?php endforeach ?>
                    </select>
                    <button class="btn btn-sm btn-primary">Tugaskan</button>
                </form>
                <a href="<?= base_url('officer/scan/' . $e['id']) ?>" class="btn btn-outline-primary w-100 mt-3"><i class="bi bi-qr-code-scan me-1"></i>Buka Halaman Check-in</a>
            </div>
        </div>
    </div>
</div>

<?php if ($e['total_sold'] == 0 && ! $bookings): ?>
    <form action="<?= base_url('manage/events/' . $e['id']) ?>" method="post" class="mt-4 text-end" data-confirm="Hapus event ini? Tindakan tidak dapat dibatalkan.">
        <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE">
        <button class="btn btn-link text-danger"><i class="bi bi-trash"></i> Hapus event</button>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
