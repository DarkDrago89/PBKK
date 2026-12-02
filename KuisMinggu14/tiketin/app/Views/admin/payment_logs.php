<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Administrasi · PRD §11.5<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="alert alert-light border small"><i class="bi bi-info-circle me-1"></i>Setiap notifikasi dari payment gateway dicatat di sini, termasuk yang <b>ditolak</b> (signature salah, nominal tidak cocok) dan yang <b>diabaikan</b> karena duplikat (idempotensi).</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-card align-middle small mb-0">
            <thead><tr><th>Waktu</th><th>Event ID Gateway</th><th>Referensi</th><th>Signature</th><th>Hasil</th><th>Payload</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="text-nowrap"><?= tgl($l['processed_at'], false, true) ?></td>
                    <td class="mono"><?= esc($l['gateway_event_id']) ?></td>
                    <td class="mono"><?= esc($l['payment_reference'] ?? '-') ?></td>
                    <td><?= $l['signature_valid'] ? '<span class="badge text-bg-success"><i class="bi bi-shield-check"></i> Valid</span>' : '<span class="badge text-bg-danger"><i class="bi bi-shield-x"></i> Invalid</span>' ?></td>
                    <td><span class="badge <?= str_starts_with($l['result'], 'processed') ? 'text-bg-primary' : (str_starts_with($l['result'], 'ignored') ? 'text-bg-secondary' : 'text-bg-danger') ?>"><?= esc($l['result']) ?></span></td>
                    <td class="mono text-muted text-truncate" style="max-width:320px" title="<?= esc($l['payload']) ?>"><?= esc($l['payload']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
