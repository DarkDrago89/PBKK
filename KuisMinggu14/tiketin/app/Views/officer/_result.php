<?php $ok = $status === 'success'; ?>
<div class="scan-result <?= $status ?>">
    <div class="d-flex gap-3 align-items-center">
        <i class="bi <?= $ok ? 'bi-check-circle-fill' : 'bi-x-octagon-fill' ?> big"></i>
        <div><div class="fs-4 fw-bold"><?= $ok ? 'TIKET VALID' : 'DITOLAK' ?></div><div><?= esc($message) ?></div></div>
    </div>
    <?php if ($t): ?>
        <hr>
        <div class="row small">
            <div class="col-6"><div class="small-caps">Peserta</div><b class="fs-6"><?= esc($t['name']) ?></b></div>
            <div class="col-6"><div class="small-caps">Kategori</div><b class="fs-6"><?= esc($t['category']) ?></b></div>
            <div class="col-6 mt-2"><div class="small-caps">Kode tiket</div><span class="mono"><?= esc($t['code']) ?></span></div>
            <div class="col-6 mt-2"><div class="small-caps">Booking</div><span class="mono"><?= esc($t['booking']) ?></span></div>
        </div>
    <?php endif ?>
</div>
