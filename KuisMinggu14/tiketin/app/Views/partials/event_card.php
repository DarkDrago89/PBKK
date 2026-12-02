<?php /** @var array $e baris dari EventModel::withSummary() */
$soldOut = (int) $e['total_available'] <= 0;
$hot     = ! $soldOut && (int) $e['total_quota'] > 0 && $e['total_sold'] / $e['total_quota'] >= 0.3;
?>
<div class="card event-card card-hover h-100 position-relative">
    <div class="position-relative">
        <?= view('partials/poster', ['e' => $e]) ?>
        <?php if ($soldOut): ?>
            <span class="tag badge text-bg-dark">Sold Out</span>
        <?php elseif ($e['event_date'] === date('Y-m-d')): ?>
            <span class="tag badge text-bg-danger"><i class="bi bi-broadcast"></i> Hari Ini</span>
        <?php elseif ($hot): ?>
            <span class="tag badge text-bg-warning"><i class="bi bi-fire"></i> Populer</span>
        <?php endif ?>
    </div>
    <div class="card-body">
        <div class="small fw-semibold mb-1" style="color: <?= esc($e['category_color']) ?>">
            <i class="bi <?= esc($e['category_icon']) ?>"></i> <?= esc($e['category_name']) ?>
        </div>
        <a href="<?= base_url('events/' . $e['slug']) ?>" class="title mb-2"><?= esc($e['event_name']) ?></a>
        <div class="small text-muted d-grid gap-1 mb-3">
            <span><i class="bi bi-calendar3 me-1"></i><?= tgl($e['event_date']) ?> · <?= jam($e['start_time']) ?> WIB</span>
            <span class="text-truncate"><i class="bi bi-geo-alt me-1"></i><?= esc($e['venue']) ?>, <?= esc($e['city']) ?></span>
        </div>
        <div class="d-flex justify-content-between align-items-end">
            <div>
                <div class="small text-muted">Mulai dari</div>
                <div class="price"><?= $e['min_price'] === null ? '-' : rupiah($e['min_price'], true) ?></div>
            </div>
            <span class="btn btn-sm <?= $soldOut ? 'btn-outline-secondary disabled' : 'btn-primary' ?>"><?= $soldOut ? 'Habis' : 'Beli Tiket' ?></span>
        </div>
    </div>
</div>
