<?php use App\Models\EventModel; ?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Event Management<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <div class="d-flex gap-2 overflow-auto">
        <a href="<?= base_url('manage/events') ?>" class="cat-chip <?= $status === '' ? 'active' : '' ?>">Semua</a>
        <?php foreach (EventModel::STATUS_LABELS as $k => [$l]): ?>
            <a href="<?= base_url('manage/events?status=' . $k) ?>" class="cat-chip <?= $status === $k ? 'active' : '' ?>"><?= $l ?></a>
        <?php endforeach ?>
    </div>
    <div class="d-flex gap-2">
        <form class="d-flex" method="get"><input type="hidden" name="status" value="<?= esc($status) ?>"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama event..."></form>
        <a href="<?= base_url('manage/events/new') ?>" class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Buat Event</a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-card table-hover align-middle mb-0">
            <thead><tr><th>Event</th><th>Jadwal</th><?php if (current_user()['role'] === 'admin'): ?><th>Organizer</th><?php endif ?><th>Penjualan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($events as $e): $pct = $e['total_quota'] ? round($e['total_sold'] / $e['total_quota'] * 100) : 0; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-3 d-grid text-white flex-none" style="width:44px;height:44px;place-items:center;background:<?= esc($e['category_color']) ?>"><i class="bi <?= esc($e['category_icon']) ?>"></i></span>
                            <div class="min-w-0"><a href="<?= base_url('manage/events/' . $e['id']) ?>" class="fw-bold text-body"><?= esc($e['event_name']) ?></a><div class="small text-muted"><?= esc($e['category_name']) ?> · <?= esc($e['city']) ?></div></div>
                        </div>
                    </td>
                    <td class="small text-nowrap"><?= tgl($e['event_date']) ?><div class="text-muted"><?= jam($e['start_time']) ?> WIB</div></td>
                    <?php if (current_user()['role'] === 'admin'): ?><td class="small"><?= esc($e['organizer_org'] ?: $e['organizer_name']) ?></td><?php endif ?>
                    <td style="min-width:150px" class="small"><?= $e['total_sold'] ?> / <?= $e['total_quota'] ?> tiket<div class="progress mt-1"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div></td>
                    <td><?= status_badge(EventModel::STATUS_LABELS, $e['status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= base_url('manage/events/' . $e['id']) ?>" class="btn btn-sm btn-outline-primary">Kelola</a>
                        <a href="<?= base_url('manage/events/' . $e['id'] . '/edit') ?>" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $events): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-calendar-plus"></i><p class="mt-2">Belum ada event. <a href="<?= base_url('manage/events/new') ?>">Buat event pertama</a></p></div></td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
