<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="container mt-4">
    <div class="stepper mb-3">
        <span class="s done"><b>1</b>Pilih Tiket</span><span class="line"></span>
        <span class="s now"><b>2</b>Data Pemesan</span><span class="line"></span>
        <span class="s"><b>3</b>Pembayaran</span><span class="line"></span>
        <span class="s"><b>4</b>E-Ticket</span>
    </div>
    <h1 class="h3 fw-bold mb-4">Checkout</h1>

    <form action="<?= base_url('customer/bookings') ?>" method="post" class="row g-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
        <?php foreach ($quantities as $tid => $q): if ($q > 0): ?><input type="hidden" name="qty[<?= (int) $tid ?>]" value="<?= (int) $q ?>"><?php endif; endforeach ?>

        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-person-vcard me-1"></i>Data Pemesan</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="contact_name">Nama lengkap</label>
                        <input class="form-control <?= isset($errors['contact_name']) ? 'is-invalid' : '' ?>" id="contact_name" name="contact_name" value="<?= esc(old('contact_name', $me['name'])) ?>" required>
                        <div class="invalid-feedback"><?= esc($errors['contact_name'] ?? '') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_phone">Nomor HP</label>
                        <input class="form-control <?= isset($errors['contact_phone']) ? 'is-invalid' : '' ?>" id="contact_phone" name="contact_phone" value="<?= esc(old('contact_phone', $me['phone'])) ?>" required>
                        <div class="invalid-feedback"><?= esc($errors['contact_phone'] ?? '') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="contact_email">Email (e-ticket dikirim ke sini)</label>
                        <input type="email" class="form-control <?= isset($errors['contact_email']) ? 'is-invalid' : '' ?>" id="contact_email" name="contact_email" value="<?= esc(old('contact_email', $me['email'])) ?>" required>
                        <div class="invalid-feedback"><?= esc($errors['contact_email'] ?? '') ?></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between"><span><i class="bi bi-people me-1"></i>Data Peserta</span><span class="small text-muted fw-normal">1 tiket = 1 peserta</span></div>
                <div class="card-body">
                    <p class="small text-muted">Nama peserta tercetak di e-ticket. Kosongkan untuk memakai data pemesan.</p>
                    <?php $n = 0; foreach ($quote['items'] as $it): for ($i = 0; $i < $it['qty']; $i++): $n++; $tid = $it['ticket']['id']; ?>
                        <div class="border rounded-3 p-3 mb-2">
                            <div class="small fw-bold mb-2">Peserta <?= $n ?> · <span class="text-primary"><?= esc($it['ticket']['ticket_name']) ?></span></div>
                            <div class="row g-2">
                                <div class="col-md-6"><input class="form-control form-control-sm" name="attendees[<?= $tid ?>][<?= $i ?>][name]" value="<?= esc(old("attendees.$tid.$i.name", $n === 1 ? $me['name'] : '')) ?>" placeholder="Nama peserta" aria-label="Nama peserta <?= $n ?>"></div>
                                <div class="col-md-6"><input type="email" class="form-control form-control-sm" name="attendees[<?= $tid ?>][<?= $i ?>][email]" value="<?= esc(old("attendees.$tid.$i.email", $n === 1 ? $me['email'] : '')) ?>" placeholder="Email peserta (opsional)" aria-label="Email peserta <?= $n ?>"></div>
                            </div>
                        </div>
                    <?php endfor; endforeach ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sticky-summary">
                <div class="card-body">
                    <div class="d-flex gap-3 mb-3">
                        <div style="width:110px;flex:none"><?= view('partials/poster', ['e' => $event, 'chip' => false]) ?></div>
                        <div><div class="fw-bold"><?= esc($event['event_name']) ?></div><div class="small text-muted"><?= tgl($event['event_date']) ?> · <?= jam($event['start_time']) ?> WIB<br><?= esc($event['venue']) ?>, <?= esc($event['city']) ?></div></div>
                    </div>
                    <div class="small-caps mb-1">Ringkasan Biaya</div>
                    <?php foreach ($quote['items'] as $it): ?>
                        <div class="summary-row"><span><?= esc($it['ticket']['ticket_name']) ?> × <?= $it['qty'] ?></span><span class="tabular"><?= rupiah($it['subtotal']) ?></span></div>
                    <?php endforeach ?>
                    <div class="summary-row text-muted"><span>Biaya layanan</span><span class="tabular"><?= rupiah($quote['admin_fee']) ?></span></div>
                    <?php if ($quote['discount']): ?><div class="summary-row text-success"><span>Diskon</span><span>-<?= rupiah($quote['discount']) ?></span></div><?php endif ?>
                    <div class="summary-row summary-total"><span>Total Pembayaran</span><span class="text-primary tabular"><?= rupiah($quote['total']) ?></span></div>

                    <div class="alert alert-info small mt-3 mb-3"><i class="bi bi-clock-history me-1"></i>Setelah menekan tombol di bawah, <b><?= $quote['qty'] ?> tiket</b> direservasi untuk Anda selama <b><?= $timeout ?> menit</b>.</div>
                    <div class="form-check mb-3">
                        <input class="form-check-input <?= isset($errors['agree']) ? 'is-invalid' : '' ?>" type="checkbox" name="agree" value="1" id="agree" required>
                        <label class="form-check-label small" for="agree">Saya menyetujui syarat & ketentuan pembelian tiket.</label>
                    </div>
                    <button class="btn btn-primary btn-lg w-100"><?= $quote['total'] === 0 ? 'Daftar Sekarang (Gratis)' : 'Buat Pesanan' ?> <i class="bi bi-arrow-right"></i></button>
                    <a href="<?= base_url('events/' . $event['slug'] . '#tiket') ?>" class="btn btn-link w-100 mt-1">Ubah pilihan tiket</a>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
