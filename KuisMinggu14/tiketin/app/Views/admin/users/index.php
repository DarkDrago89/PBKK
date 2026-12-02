<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Administrasi<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <div class="d-flex gap-2 overflow-auto">
        <a href="<?= base_url('admin/users') ?>" class="cat-chip <?= $role === '' ? 'active' : '' ?>">Semua <span class="badge text-bg-light"><?= array_sum($counts) ?></span></a>
        <?php foreach ($roles as $r): ?><a href="<?= base_url('admin/users?role=' . $r['role_name']) ?>" class="cat-chip <?= $role === $r['role_name'] ? 'active' : '' ?>"><?= esc($r['label']) ?> <span class="badge text-bg-light"><?= $counts[$r['role_name']] ?? 0 ?></span></a><?php endforeach ?>
    </div>
    <div class="d-flex gap-2">
        <form method="get"><input type="hidden" name="role" value="<?= esc($role) ?>"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama / email"></form>
        <a href="<?= base_url('admin/users/new') ?>" class="btn btn-primary text-nowrap"><i class="bi bi-person-plus"></i> Tambah</a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-card table-hover align-middle small mb-0">
            <thead><tr><th>Pengguna</th><th>Role</th><th>Telepon / Organisasi</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= esc(mb_substr($u['name'], 0, 1)) ?></span><div><b><?= esc($u['name']) ?></b><div class="text-muted"><?= esc($u['email']) ?></div></div></div></td>
                    <td><span class="badge text-bg-light border"><?= esc($u['role_label']) ?></span></td>
                    <td><?= esc($u['phone'] ?? '-') ?><div class="text-muted"><?= esc($u['organization'] ?? '') ?></div></td>
                    <td><?= $u['last_login_at'] ? tgl($u['last_login_at'], false, true) : '<span class="text-muted">Belum pernah</span>' ?></td>
                    <td><span class="badge <?= $u['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $u['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= base_url('admin/users/' . $u['id'] . '/edit') ?>" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                        <?php if ((int) $u['id'] !== current_user()['id']): ?>
                            <form method="post" action="<?= base_url('admin/users/' . $u['id'] . '/toggle') ?>" class="d-inline" data-confirm="<?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= esc($u['name']) ?>?">
                                <?= csrf_field() ?><button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
