<?php
$errors = session()->getFlashdata('errors') ?? [];
$v      = static fn (string $f, $d = '') => old($f, $u[$f] ?? $d);
$self   = $u && (int) $u['id'] === current_user()['id'];
?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('admin/users') ?>">Pengguna</a> / <?= $u ? 'Edit' : 'Baru' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<form action="<?= base_url($u ? 'admin/users/' . $u['id'] : 'admin/users') ?>" method="post" class="card" style="max-width:760px" novalidate>
    <?= csrf_field() ?>
    <?php if ($u): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="card-body row g-3">
        <?php foreach ([['name', 'Nama lengkap', 'text'], ['email', 'Email', 'email'], ['phone', 'Nomor HP', 'tel'], ['organization', 'Organisasi (untuk organizer)', 'text']] as [$f, $l, $t]): ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= $f ?>"><?= $l ?></label>
                <input type="<?= $t ?>" class="form-control <?= isset($errors[$f]) ? 'is-invalid' : '' ?>" id="<?= $f ?>" name="<?= $f ?>" value="<?= esc($v($f)) ?>">
                <div class="invalid-feedback"><?= esc($errors[$f] ?? '') ?></div>
            </div>
        <?php endforeach ?>
        <div class="col-md-4">
            <label class="form-label" for="role_id">Role</label>
            <select class="form-select" id="role_id" name="role_id" <?= $self ? 'disabled' : '' ?>>
                <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string) $v('role_id', 4) === (string) $r['id'] ? 'selected' : '' ?>><?= esc($r['label']) ?></option><?php endforeach ?>
            </select>
            <?php if ($self): ?><input type="hidden" name="role_id" value="<?= $u['role_id'] ?>"><?php endif ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status" <?= $self ? 'disabled' : '' ?>>
                <option value="active">Aktif</option><option value="inactive" <?= $v('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <?php if ($self): ?><input type="hidden" name="status" value="active"><?php endif ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="password">Password <?= $u ? '<span class="text-muted fw-normal">(kosongkan jika tetap)</span>' : '' ?></label>
            <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" autocomplete="new-password">
            <div class="invalid-feedback"><?= esc($errors['password'] ?? '') ?></div>
        </div>
        <div class="col-12 small text-muted">
            <?php foreach ($roles as $r): ?><div><b><?= esc($r['label']) ?>:</b> <?= esc($r['description']) ?></div><?php endforeach ?>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2"><button class="btn btn-primary">Simpan</button><a href="<?= base_url('admin/users') ?>" class="btn btn-light">Batal</a></div>
</form>
<?= $this->endSection() ?>
