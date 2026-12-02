<?php
$isCustomer = current_user()['role'] === 'customer';
$errors     = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend($isCustomer ? 'layouts/public' : 'layouts/panel') ?>
<?= $this->section('content') ?>
<?php if ($isCustomer): ?><?= view('customer/_nav', ['heading' => 'Profil Saya']) ?><div class="container mt-4"><?php endif ?>

<div class="row g-4">
    <div class="col-lg-7">
        <form action="<?= base_url('profile') ?>" method="post" class="card mb-4">
            <?= csrf_field() ?>
            <div class="card-header">Data Akun</div>
            <div class="card-body row g-3">
                <div class="col-12 d-flex align-items-center gap-3">
                    <span class="avatar" style="width:56px;height:56px;font-size:1.3rem"><?= esc(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></span>
                    <div><div class="fw-bold"><?= esc($profile['email']) ?></div><span class="badge text-bg-primary"><?= esc($profile['role_label']) ?></span></div>
                </div>
                <div class="col-md-6"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" value="<?= esc(old('name', $profile['name'])) ?>" required></div>
                <div class="col-md-6"><label class="form-label" for="phone">Nomor HP</label><input class="form-control" id="phone" name="phone" value="<?= esc(old('phone', $profile['phone'])) ?>"></div>
                <?php if (! $isCustomer): ?>
                    <div class="col-12"><label class="form-label" for="organization">Organisasi</label><input class="form-control" id="organization" name="organization" value="<?= esc(old('organization', $profile['organization'])) ?>"></div>
                <?php endif ?>
                <div class="col-12"><button class="btn btn-primary">Simpan Profil</button></div>
            </div>
        </form>
        <form action="<?= base_url('profile/password') ?>" method="post" class="card">
            <?= csrf_field() ?>
            <div class="card-header">Ubah Password</div>
            <div class="card-body row g-3">
                <div class="col-12"><label class="form-label" for="cp">Password saat ini</label><input type="password" class="form-control" id="cp" name="current_password" required></div>
                <div class="col-md-6"><label class="form-label" for="np">Password baru</label><input type="password" class="form-control" id="np" name="new_password" minlength="8" required></div>
                <div class="col-md-6"><label class="form-label" for="cfp">Ulangi password baru</label><input type="password" class="form-control" id="cfp" name="confirm_password" required></div>
                <div class="col-12"><button class="btn btn-outline-primary">Ganti Password</button></div>
            </div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Riwayat Aktivitas</div>
            <ul class="list-group list-group-flush small">
                <?php foreach ($activities as $a): ?>
                    <li class="list-group-item"><div class="fw-semibold"><?= esc($a['description']) ?></div><div class="text-muted"><?= tgl($a['created_at'], false, true) ?> · <?= esc($a['ip_address']) ?></div></li>
                <?php endforeach ?>
                <?php if (! $activities): ?><li class="list-group-item text-muted">Belum ada aktivitas.</li><?php endif ?>
            </ul>
        </div>
    </div>
</div>

<?php if ($isCustomer): ?></div><?php endif ?>
<?= $this->endSection() ?>
