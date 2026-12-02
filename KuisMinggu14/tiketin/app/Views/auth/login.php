<!doctype html>
<html lang="id">
<head><?= $this->include('layouts/head') ?></head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <a class="brand text-white" href="<?= base_url('/') ?>"><span class="brand-mark" style="background:#fff;color:#5B21B6"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <div style="position:relative;z-index:1">
            <h1 class="fw-bold display-6 mb-3">Satu akun untuk<br>semua tiket acaramu.</h1>
            <p class="opacity-75 mb-4">Pesan tiket seminar, konser, kelas, festival, dan acara komunitas. Bayar dengan VA, QRIS, atau e-wallet, lalu e-ticket ber-QR langsung terbit di akunmu.</p>
            <div class="d-grid gap-3 small">
                <div class="d-flex gap-2"><i class="bi bi-lightning-charge-fill text-warning"></i>E-ticket terbit otomatis setelah pembayaran terverifikasi</div>
                <div class="d-flex gap-2"><i class="bi bi-shield-check text-warning"></i>QR Code unik, tidak bisa dipakai dua kali</div>
                <div class="d-flex gap-2"><i class="bi bi-graph-up-arrow text-warning"></i>Organizer memantau penjualan & kehadiran secara real-time</div>
            </div>
        </div>
        <div class="small opacity-50">&copy; <?= date('Y') ?> TIKETIN</div>
    </div>

    <div class="auth-form">
        <div class="inner">
            <a class="brand d-lg-none mb-4" href="<?= base_url('/') ?>"><span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
            <h2 class="fw-bold mb-1">Masuk</h2>
            <p class="text-muted mb-4">Belum punya akun? <a href="<?= base_url('register') ?>" class="fw-semibold">Daftar gratis</a></p>

            <?= view('partials/flash', ['flashContainer' => 'p-0 mb-3']) ?>

            <form action="<?= base_url('login') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= esc(old('email')) ?>" placeholder="nama@email.com" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control form-control-lg" id="password" name="password" placeholder="••••••••" required>
                        <button class="btn btn-light border" type="button" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password'"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100">Masuk</button>
            </form>

            <div class="card mt-4 demo-acc">
                <div class="card-body">
                    <div class="fw-bold mb-2"><i class="bi bi-info-circle me-1"></i>Akun demo (klik untuk mengisi)</div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ([['Customer', 'agil@tiketin.test', 'customer123'], ['Admin', 'admin@tiketin.test', 'admin123'],
                            ['Organizer', 'organizer@tiketin.test', 'organizer123'], ['Officer', 'officer@tiketin.test', 'officer123']] as [$l, $e, $p]): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="email.value='<?= $e ?>';password.value='<?= $p ?>'"><?= $l ?></button>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
