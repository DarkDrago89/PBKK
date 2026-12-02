<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Reporting<?= $this->endSection() ?>
<?= $this->section('content') ?>
<p class="text-muted"><?= current_user()['role'] === 'organizer' ? 'Laporan otomatis dibatasi pada event yang Anda kelola.' : 'Laporan seluruh event di platform.' ?> Setiap laporan dapat difilter periode/event lalu diunduh sebagai PDF atau Excel (.xlsx).</p>
<div class="row g-3">
    <?php foreach ($types as $key => [$label, $fr, $icon]): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card card-hover h-100 position-relative">
                <div class="card-body">
                    <div class="d-flex justify-content-between"><span class="stat p-0"><span class="ico bg-primary-subtle text-primary"><i class="bi <?= $icon ?>"></i></span></span><span class="badge text-bg-light border"><?= $fr ?></span></div>
                    <h2 class="h6 fw-bold mt-3"><a href="<?= base_url('manage/reports/' . $key) ?>" class="stretched-link text-body text-decoration-none"><?= $label ?></a></h2>
                    <div class="small text-muted">Lihat di web, unduh PDF / Excel</div>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
