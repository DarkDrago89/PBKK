<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<div class="bg-white border-bottom">
    <div class="container py-4">
        <h1 class="h3 fw-bold mb-1">Jelajahi Event</h1>
        <p class="text-muted mb-3">Temukan acara yang akan datang dan pesan tiketnya sekarang.</p>
        <div class="d-flex gap-2 overflow-auto pb-1">
            <a href="<?= base_url('events?' . http_build_query(array_merge($filters, ['category' => '']))) ?>" class="cat-chip <?= $filters['category'] === '' ? 'active' : '' ?>"><i class="bi bi-grid"></i>Semua</a>
            <?php foreach ($categories as $c): ?>
                <a href="<?= base_url('events?' . http_build_query(array_merge($filters, ['category' => $c['slug']]))) ?>" class="cat-chip <?= $filters['category'] === $c['slug'] ? 'active' : '' ?>">
                    <i class="bi <?= esc($c['icon']) ?>" style="color:<?= esc($c['color']) ?>"></i><?= esc($c['category_name']) ?>
                </a>
            <?php endforeach ?>
        </div>
    </div>
</div>

<div class="container mt-4">
    <form class="card mb-4" method="get">
        <div class="card-body row g-2 align-items-end">
            <input type="hidden" name="category" value="<?= esc($filters['category']) ?>">
            <div class="col-md-4">
                <label class="form-label small">Kata kunci</label>
                <input type="search" name="q" value="<?= esc($filters['q']) ?>" class="form-control" placeholder="Nama event, venue, kota">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small">Kota</label>
                <select name="city" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($cities as $c): ?><option <?= $filters['city'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small">Bulan</label>
                <input type="month" name="month" value="<?= esc($filters['month']) ?>" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small">Urutkan</label>
                <select name="sort" class="form-select">
                    <option value="date">Tanggal terdekat</option>
                    <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Terpopuler</option>
                    <option value="price" <?= $filters['sort'] === 'price' ? 'selected' : '' ?>>Harga termurah</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <div class="form-check mb-2 me-auto">
                    <input class="form-check-input" type="checkbox" name="price" value="free" id="free" <?= $filters['price'] === 'free' ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="free">Gratis</label>
                </div>
                <button class="btn btn-primary"><i class="bi bi-funnel"></i></button>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="text-muted small"><b class="text-body"><?= $pager->getTotal() ?></b> event ditemukan</div>
        <?php if (array_filter($filters)): ?><a href="<?= base_url('events') ?>" class="small">Reset filter</a><?php endif ?>
    </div>

    <?php if (! $events): ?>
        <div class="card"><div class="empty"><i class="bi bi-calendar-x"></i><p class="mt-2 mb-0">Belum ada event yang cocok dengan pencarian Anda.</p></div></div>
    <?php endif ?>

    <div class="row g-4">
        <?php foreach ($events as $e): ?>
            <div class="col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div>
        <?php endforeach ?>
    </div>
    <div class="mt-4"><?= $pager->links() ?></div>
</div>

<?= $this->endSection() ?>
