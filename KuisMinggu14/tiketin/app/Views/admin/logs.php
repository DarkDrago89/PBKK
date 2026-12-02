<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Administrasi · NFR-015<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form method="get" class="mb-3" style="max-width:360px"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari aktivitas / pengguna"></form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-card align-middle small mb-0">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="text-nowrap"><?= tgl($l['created_at'], false, true) ?></td>
                    <td><?= esc($l['user_name'] ?? '-') ?></td>
                    <td><span class="badge <?= str_contains($l['activity'], 'failed') || str_contains($l['activity'], 'rejected') ? 'text-bg-danger' : 'text-bg-light border' ?> mono"><?= esc($l['activity']) ?></span></td>
                    <td><?= esc($l['description']) ?></td>
                    <td class="mono text-muted"><?= esc($l['ip_address']) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $logs): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
