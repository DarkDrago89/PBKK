<!doctype html>
<html lang="id">
<head><?= $this->include('layouts/head') ?></head>
<body>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>
<div class="auth-wrap">
    <div class="auth-side">
        <a class="brand text-white" href="<?= base_url('/') ?>"><span class="brand-mark" style="background:#fff;color:#5B21B6"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <div style="position:relative;z-index:1">
            <h1 class="fw-bold display-6 mb-3">Daftar dan mulai<br>pesan tiket.</h1>
            <p class="opacity-75">Pendaftaran gratis. Akun yang dibuat di sini adalah akun <b>Customer</b>. Akun Organizer dan Ticket Officer dibuat oleh admin TIKETIN.</p>
        </div>
        <div class="small opacity-50">&copy; <?= date('Y') ?> TIKETIN</div>
    </div>
    <div class="auth-form">
        <div class="inner">
            <h2 class="fw-bold mb-1">Buat Akun</h2>
            <p class="text-muted mb-4">Sudah punya akun? <a href="<?= base_url('login') ?>" class="fw-semibold">Masuk</a></p>

            <form action="<?= base_url('register') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <?php foreach ([
                    ['name', 'Nama Lengkap', 'text', 'Sesuai identitas', 'name'],
                    ['email', 'Email', 'email', 'nama@email.com', 'email'],
                    ['phone', 'Nomor HP', 'tel', '081234567890', 'tel'],
                ] as [$f, $label, $type, $ph, $ac]): ?>
                    <div class="mb-3">
                        <label class="form-label" for="<?= $f ?>"><?= $label ?></label>
                        <input type="<?= $type ?>" class="form-control <?= isset($errors[$f]) ? 'is-invalid' : '' ?>" id="<?= $f ?>" name="<?= $f ?>" value="<?= esc(old($f)) ?>" placeholder="<?= $ph ?>" autocomplete="<?= $ac ?>" required>
                        <div class="invalid-feedback"><?= esc($errors[$f] ?? '') ?></div>
                    </div>
                <?php endforeach ?>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" placeholder="Min. 8 karakter" autocomplete="new-password" required>
                        <div class="invalid-feedback"><?= esc($errors['password'] ?? '') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="password_confirm">Ulangi Password</label>
                        <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                        <div class="invalid-feedback"><?= esc($errors['password_confirm'] ?? '') ?></div>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100">Daftar</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
