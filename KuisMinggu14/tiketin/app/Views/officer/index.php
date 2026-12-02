<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Ticket Officer<?= $this->endSection() ?>
<?= $this->section('content') ?>
<p class="text-muted">Pilih acara yang Anda jaga. <?= current_user()['role'] === 'officer' ? 'Hanya acara yang ditugaskan kepada Anda yang muncul.' : '' ?> Check-in hanya dibuka pada hari acara.</p>
<div class="row g-4">
    <?php foreach ($events as $e): $today = $e['event_date'] === date('Y-m-d'); $a = $e['attendance']; ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 <?= $today ? 'border-primary border-2' : '' ?>">
                <?= view('partials/poster', ['e' => $e]) ?>
                <div class="card-body">
                    <?php if ($today): ?><span class="badge text-bg-danger mb-2"><i class="bi bi-broadcast"></i> Berlangsung hari ini</span><?php endif ?>
                    <h2 class="h6 fw-bold"><?= esc($e['event_name']) ?></h2>
                    <div class="small text-muted mb-3"><?= tgl($e['event_date']) ?> · <?= jam($e['start_time']) ?> · <?= esc($e['venue']) ?></div>
                    <div class="d-flex justify-content-between small"><span>Hadir <b><?= $a['checked_in'] ?></b> / <?= $a['issued'] ?></span><span><?= $a['rate'] ?>%</span></div>
                    <div class="progress mt-1 mb-3"><div class="progress-bar" style="width:<?= $a['rate'] ?>%"></div></div>
                    <a href="<?= base_url('officer/scan/' . $e['id']) ?>" class="btn <?= $today ? 'btn-primary' : 'btn-outline-primary' ?> w-100"><i class="bi bi-qr-code-scan me-1"></i><?= $today ? 'Mulai Scan' : 'Buka Check-in' ?></a>
                </div>
            </div>
        </div>
    <?php endforeach ?>
    <?php if (! $events): ?><div class="col-12"><div class="card"><div class="empty"><i class="bi bi-calendar-x"></i><p class="mt-2 mb-0">Belum ada acara yang ditugaskan kepada Anda.</p></div></div></div><?php endif ?>
</div>
<?= $this->endSection() ?>
