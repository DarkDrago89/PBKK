<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 28px 40px; }
    body { font-family: Helvetica, Arial, sans-serif; color: #1E1B4B; font-size: 9.5px; }
    .head { border-bottom: 3px solid #5B21B6; padding-bottom: 8px; margin-bottom: 12px; }
    .brand { font-size: 18px; font-weight: bold; color: #5B21B6; }
    h1 { font-size: 15px; margin: 4px 0 2px; }
    .meta { color: #6B7280; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #5B21B6; color: #fff; text-align: left; padding: 6px 5px; font-size: 8.5px; text-transform: uppercase; }
    table.data td { padding: 5px; border-bottom: 1px solid #E7E5F0; }
    table.data tr:nth-child(even) td { background: #FAF9FE; }
    table.data tr.total td { font-weight: bold; background: #F3EEFF; border-top: 2px solid #5B21B6; }
    .num { text-align: right; }
    .foot { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8px; color: #9CA3AF; }
</style>
</head>
<body>
<?php
$fmt = static function (string $k, $v, array $money) {
    if (in_array($k, $money, true)) {
        return rupiah($v);
    }
    if (in_array($k, ['date'], true)) {
        return tgl($v, false);
    }
    if (in_array($k, ['created', 'paid_at', 'used_at'], true)) {
        return $v ? tgl($v, false, true) : '-';
    }

    return $v;
};
$numeric = array_merge($report['money'], ['tickets', 'quota', 'sold', 'bookings', 'issued', 'checked_in', 'rate']);
?>
<div class="head">
    <div class="brand">TIKETIN</div>
    <h1><?= esc($report['title']) ?></h1>
    <div class="meta">
        <?php if ($report['period']): ?>Periode: <?= tgl($report['period'][0], false) ?> s.d. <?= tgl($report['period'][1], false) ?> · <?php endif ?>
        Dicetak: <?= tgl(date('Y-m-d H:i:s'), false, true) ?> oleh <?= esc($user['name']) ?> (<?= role_label($user['role']) ?>) · <?= count($report['rows']) ?> baris
    </div>
</div>
<table class="data">
    <thead><tr><th>#</th><?php foreach ($report['columns'] as $k => $label): ?><th class="<?= in_array($k, $numeric, true) ? 'num' : '' ?>"><?= esc($label) ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php foreach ($report['rows'] as $i => $r): ?>
        <tr><td><?= $i + 1 ?></td><?php foreach ($report['columns'] as $k => $_): ?><td class="<?= in_array($k, $numeric, true) ? 'num' : '' ?>"><?= esc((string) $fmt($k, $r[$k] ?? '', $report['money'])) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
    <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['columns']) + 1 ?>" style="text-align:center;padding:20px">Tidak ada data pada periode ini.</td></tr><?php endif ?>
    <?php if ($report['totals'] && $report['rows']): ?>
        <tr class="total"><td></td><?php $first = true; foreach ($report['columns'] as $k => $_): ?>
            <td class="<?= in_array($k, $numeric, true) ? 'num' : '' ?>"><?= isset($report['totals'][$k]) ? esc((string) $fmt($k, $report['totals'][$k], $report['money'])) : ($first ? 'TOTAL' : '') ?></td>
        <?php $first = false; endforeach ?></tr>
    <?php endif ?>
    </tbody>
</table>
<div class="foot">TIKETIN · Online Ticket Booking & Management System · Laporan dibuat otomatis oleh sistem</div>
</body>
</html>
