<?php
$r       = $report;
$numeric = array_merge($r['money'], ['tickets', 'quota', 'sold', 'bookings', 'issued', 'checked_in', 'rate']);
$query   = http_build_query(array_filter($filters));
$fmt     = static function (string $k, $v) use ($r) {
    if (in_array($k, $r['money'], true)) {
        return rupiah($v);
    }
    if ($k === 'date') {
        return tgl($v, false);
    }
    if (in_array($k, ['created', 'paid_at', 'used_at'], true)) {
        return $v ? tgl($v, false, true) : '-';
    }
    if ($k === 'status') {
        return '<span class="badge text-bg-light border">' . esc($v) . '</span>';
    }

    return esc((string) $v);
};
?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('manage/reports') ?>">Laporan</a> / <?= esc($types[$r['type']][1]) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>

<form class="card mb-3" method="get">
    <div class="card-body row g-2 align-items-end">
        <?php if ($r['period']): ?>
            <div class="col-md-3"><label class="form-label small" for="from">Dari</label><input type="date" class="form-control" id="from" name="from" value="<?= esc($r['period'][0]) ?>"></div>
            <div class="col-md-3"><label class="form-label small" for="to">Sampai</label><input type="date" class="form-control" id="to" name="to" value="<?= esc($r['period'][1]) ?>"></div>
        <?php endif ?>
        <?php if ($r['type'] !== 'events'): ?>
            <div class="col-md-4"><label class="form-label small" for="event_id">Event</label>
                <select class="form-select" id="event_id" name="event_id"><option value="">Semua event</option>
                    <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (int) $filters['event_id'] === (int) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?>
                </select></div>
        <?php endif ?>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Terapkan</button></div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><?= esc($r['title']) ?> <span class="text-muted fw-normal small">· <?= count($r['rows']) ?> baris<?= $r['period'] ? ' · ' . tgl($r['period'][0], false) . ' s.d. ' . tgl($r['period'][1], false) : '' ?></span></span>
        <div class="d-flex gap-2">
            <a href="<?= base_url('manage/reports/' . $r['type'] . '/pdf' . ($query ? '?' . $query : '')) ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
            <a href="<?= base_url('manage/reports/' . $r['type'] . '/xlsx' . ($query ? '?' . $query : '')) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Unduh Excel</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-card table-hover align-middle small mb-0">
            <thead><tr><?php foreach ($r['columns'] as $k => $label): ?><th class="<?= in_array($k, $numeric, true) ? 'text-end' : '' ?>"><?= esc($label) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php foreach ($r['rows'] as $row): ?>
                <tr><?php foreach ($r['columns'] as $k => $_): ?><td class="<?= in_array($k, $numeric, true) ? 'text-end tabular' : '' ?> <?= in_array($k, ['reference', 'booking', 'ticket'], true) ? 'mono' : '' ?>"><?= $fmt($k, $row[$k] ?? '') ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            <?php if (! $r['rows']): ?><tr><td colspan="<?= count($r['columns']) ?>" class="text-center text-muted py-4">Tidak ada data pada filter ini.</td></tr><?php endif ?>
            </tbody>
            <?php if ($r['totals'] && $r['rows']): ?>
                <tfoot><tr class="fw-bold table-light"><?php $first = true; foreach ($r['columns'] as $k => $_): ?><td class="<?= in_array($k, $numeric, true) ? 'text-end tabular' : '' ?>"><?= isset($r['totals'][$k]) ? $fmt($k, $r['totals'][$k]) : ($first ? 'TOTAL' : '') ?></td><?php $first = false; endforeach ?></tr></tfoot>
            <?php endif ?>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
