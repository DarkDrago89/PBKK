<?php use App\Models\BookingModel; $isAdmin = current_user()['role'] === 'admin'; $s = $stats; ?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><?= $isAdmin ? 'Ringkasan seluruh platform' : 'Ringkasan event yang Anda kelola' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>

<?php if ($review): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
        <i class="bi bi-inbox fs-5"></i><b><?= count($review) ?> event menunggu persetujuan:</b>
        <?php foreach ($review as $e): ?><a href="<?= base_url('manage/events/' . $e['id']) ?>" class="badge text-bg-light border text-decoration-none"><?= esc($e['event_name']) ?></a><?php endforeach ?>
    </div>
<?php endif ?>

<div class="row g-3 mb-4">
    <?php foreach ([
        [$isAdmin ? 'Total Event' : 'Event Saya', $s['events_total'], $s['events_published'] . ' tayang', 'bi-calendar-event', '#5B21B6'],
        ['Tiket Terjual', number_format($s['tickets_sold'], 0, ',', '.'), $s['transactions'] . ' transaksi lunas', 'bi-ticket-perforated', '#DB2777'],
        ['Pendapatan', rupiah($s['revenue']), $s['pending'] . ' menunggu bayar', 'bi-cash-coin', '#059669'],
        ['Check-in', $s['checked_in'] . ' / ' . $s['issued'], ($s['issued'] ? round($s['checked_in'] / $s['issued'] * 100) : 0) . '% tiket terpakai', 'bi-person-check', '#2563EB'],
    ] as [$l, $v, $sub, $ic, $c]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat h-100 d-flex flex-row gap-3 align-items-center">
                <span class="ico" style="background:<?= $c ?>1a;color:<?= $c ?>"><i class="bi <?= $ic ?>"></i></span>
                <div class="min-w-0"><div class="small text-muted"><?= $l ?></div><div class="val tabular text-truncate"><?= $v ?></div><div class="small text-muted"><?= $sub ?></div></div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Penjualan 14 Hari Terakhir</span><a href="<?= base_url('manage/reports/sales') ?>" class="small fw-normal">Laporan lengkap</a></div>
            <div class="card-body"><canvas id="salesChart" height="110" aria-label="Grafik penjualan harian"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header">Tiket Terjual per Kategori</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php if ($s['by_category']): ?><canvas id="catChart" height="220" aria-label="Komposisi kategori"></canvas><?php else: ?><span class="text-muted small">Belum ada penjualan.</span><?php endif ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Transaksi Terbaru</span><a href="<?= base_url('manage/bookings') ?>" class="small fw-normal">Semua</a></div>
            <div class="table-responsive">
                <table class="table table-card table-hover align-middle small mb-0">
                    <thead><tr><th>Booking</th><th>Customer</th><th>Event</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $b): ?>
                        <tr>
                            <td><a href="<?= base_url('manage/bookings/' . $b['booking_code']) ?>" class="mono"><?= esc($b['booking_code']) ?></a><div class="text-muted"><?= tgl($b['booking_date'], false, true) ?></div></td>
                            <td><?= esc($b['customer_name']) ?></td>
                            <td class="text-truncate" style="max-width:140px"><?= esc($b['event_name']) ?></td>
                            <td class="text-end tabular"><?= rupiah($b['total_amount']) ?></td>
                            <td><?= status_badge(BookingModel::STATUS_LABELS, $b['status']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header">Event Terpopuler</div>
            <div class="card-body d-grid gap-3 align-content-start">
                <?php foreach ($popular as $e): $pct = $e['total_quota'] ? round($e['total_sold'] / $e['total_quota'] * 100) : 0; ?>
                    <div>
                        <div class="d-flex justify-content-between small"><a href="<?= base_url('manage/events/' . $e['id']) ?>" class="fw-semibold text-body text-truncate me-2"><?= esc($e['event_name']) ?></a><span class="text-muted text-nowrap"><?= $e['total_sold'] ?>/<?= $e['total_quota'] ?></span></div>
                        <div class="progress mt-1"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
                    </div>
                <?php endforeach ?>
                <?php if (! $popular): ?><div class="text-muted small">Belum ada event yang tayang.</div><?php endif ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.color = '#6B7280';
Chart.defaults.animation = false; // dashboard: data langsung tampil, tidak dianimasikan ulang saat resize
const chart = <?= json_encode($s['chart']) ?>;
new Chart(document.getElementById('salesChart'), {
    data: {
        labels: chart.labels,
        datasets: [
            { type: 'bar', label: 'Pendapatan (Rp)', data: chart.revenue, backgroundColor: '#7C3AED', borderRadius: 6, yAxisID: 'y' },
            { type: 'line', label: 'Transaksi', data: chart.bookings, borderColor: '#F59E0B', backgroundColor: '#F59E0B', tension: .35, yAxisID: 'y1' },
        ],
    },
    options: {
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.dataset.yAxisID === 'y' ? ' Rp' + c.raw.toLocaleString('id-ID') : ' ' + c.raw + ' transaksi' } } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#F0EEF7' }, ticks: { callback: v => 'Rp' + (v >= 1e6 ? (v / 1e6) + 'jt' : (v / 1e3) + 'rb') } },
            y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0 } },
            x: { grid: { display: false } },
        },
    },
});
<?php if ($s['by_category']): ?>
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($s['by_category'], 'label')) ?>,
        datasets: [{ data: <?= json_encode(array_map('intval', array_column($s['by_category'], 'n'))) ?>, backgroundColor: <?= json_encode(array_column($s['by_category'], 'color')) ?>, borderWidth: 2 }],
    },
    options: { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } },
});
<?php endif ?>
</script>
<?= $this->endSection() ?>
