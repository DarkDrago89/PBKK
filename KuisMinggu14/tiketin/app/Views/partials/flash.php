<?php
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors');
?>
<?php if ($flashSuccess || $flashError || $flashErrors): ?>
<div class="<?= $flashContainer ?? 'container' ?> mt-3">
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex gap-2 align-items-start shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i><div><?= esc($flashSuccess) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2 align-items-start shadow-sm" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5"></i><div><?= esc($flashError) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>
    <?php if ($flashErrors): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa kembali isian Anda:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ((array) $flashErrors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>
</div>
<?php endif ?>
