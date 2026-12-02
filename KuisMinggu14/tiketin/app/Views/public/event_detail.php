<?php

use App\Models\TicketCategoryModel;

?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $u = current_user(); $canBuy = ! $isPast && ! $preview && (! $u || $u['role'] === 'customer'); ?>

<div class="container mt-4">
    <?php if ($preview): ?>
        <div class="alert alert-warning"><i class="bi bi-eye me-1"></i>Mode pratinjau: event ini berstatus <b><?= esc($event['status']) ?></b> dan belum tampil di katalog.</div>
    <?php endif ?>
    <nav class="small mb-3"><a href="<?= base_url('events') ?>">Event</a> <i class="bi bi-chevron-right mx-1"></i> <a href="<?= base_url('events?category=' . $event['category_slug']) ?>"><?= esc($event['category_name']) ?></a></nav>

    <div class="row g-4">
        <div class="col-lg-7">
            <?= view('partials/poster', ['e' => $event, 'size' => 'poster-lg', 'chip' => false]) ?>

            <div class="mt-4">
                <span class="badge rounded-pill mb-2" style="background:<?= esc($event['category_color']) ?>"><i class="bi <?= esc($event['category_icon']) ?> me-1"></i><?= esc($event['category_name']) ?></span>
                <h1 class="h2 fw-bold"><?= esc($event['event_name']) ?></h1>
                <div class="text-muted">Diselenggarakan oleh <b class="text-body"><?= esc($event['organizer_org'] ?: $event['organizer_name']) ?></b></div>
            </div>

            <div class="row g-3 my-3">
                <div class="col-sm-6"><div class="card h-100"><div class="card-body d-flex gap-3"><i class="bi bi-calendar-event fs-3 text-primary"></i><div><div class="small text-muted">Tanggal & Waktu</div><b><?= tgl($event['event_date']) ?></b><div class="small"><?= jam($event['start_time']) ?> – <?= jam($event['end_time']) ?> WIB</div></div></div></div></div>
                <div class="col-sm-6"><div class="card h-100"><div class="card-body d-flex gap-3"><i class="bi bi-geo-alt fs-3 text-primary"></i><div><div class="small text-muted">Lokasi</div><b><?= esc($event['venue']) ?></b><div class="small"><?= esc($event['address']) ?>, <?= esc($event['city']) ?></div></div></div></div></div>
            </div>

            <div class="card">
                <div class="card-header">Deskripsi Acara</div>
                <div class="card-body"><p class="mb-0" style="white-space:pre-line"><?= esc($event['description']) ?></p></div>
            </div>

            <div class="card mt-3">
                <div class="card-header">Syarat & Ketentuan</div>
                <div class="card-body small text-muted">
                    <ul class="mb-0 ps-3">
                        <li>Satu e-ticket berlaku untuk satu peserta dan satu kali check-in.</li>
                        <li>Tiket direservasi selama 15 menit setelah checkout. Jika tidak dibayar, pemesanan otomatis dibatalkan.</li>
                        <li>Tunjukkan QR Code e-ticket kepada petugas di pintu masuk. Tiket yang sudah dipindai tidak dapat digunakan kembali.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-5" id="tiket">
            <div class="sticky-summary">
                <form action="<?= base_url('checkout/' . $event['slug']) ?>" method="get" class="card" id="ticketForm">
                    <div class="card-header d-flex justify-content-between"><span><i class="bi bi-ticket-perforated me-1"></i>Pilih Tiket</span>
                        <span class="small text-muted fw-normal">Sisa <?= number_format((int) $event['total_available'], 0, ',', '.') ?> tiket</span></div>
                    <div class="card-body d-grid gap-2">
                        <?php if (! $tickets): ?><div class="text-muted small">Kategori tiket belum tersedia.</div><?php endif ?>
                        <?php foreach ($tickets as $t): [$open, $label] = TicketCategoryModel::saleState($t); $avail = TicketCategoryModel::available($t); ?>
                            <div class="ticket-option <?= $open && $canBuy ? '' : 'disabled' ?>" data-price="<?= (int) $t['price'] ?>">
                                <div class="d-flex justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold"><?= esc($t['ticket_name']) ?></div>
                                        <div class="small text-muted"><?= esc($t['description'] ?? '') ?></div>
                                        <div class="price mt-1"><?= rupiah($t['price'], true) ?></div>
                                    </div>
                                    <div class="text-end">
                                        <?php if ($open && $canBuy): ?>
                                            <div class="qty">
                                                <button type="button" data-step="-1" aria-label="Kurangi">−</button>
                                                <input type="number" name="qty[<?= $t['id'] ?>]" value="0" min="0" max="<?= min($avail, (int) $t['max_per_order']) ?>" aria-label="Jumlah <?= esc($t['ticket_name']) ?>" readonly>
                                                <button type="button" data-step="1" aria-label="Tambah">+</button>
                                            </div>
                                            <div class="small text-muted mt-1">Maks. <?= $t['max_per_order'] ?>/pesanan</div>
                                        <?php else: ?>
                                            <span class="badge text-bg-light border"><?= esc($open ? ($isPast ? 'Acara selesai' : 'Tersedia') : $label) ?></span>
                                        <?php endif ?>
                                    </div>
                                </div>
                                <?php if ($open && $avail <= 20): ?><div class="small text-danger fw-semibold mt-2"><i class="bi bi-hourglass-split"></i> Tersisa <?= $avail ?> tiket!</div><?php endif ?>
                                <div class="small text-muted mt-1"><i class="bi bi-clock"></i> Penjualan s.d. <?= tgl($t['sale_end'], false, true) ?></div>
                            </div>
                        <?php endforeach ?>
                    </div>
                    <div class="card-footer bg-white p-3">
                        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><span id="sumQty">0</span> tiket</span><b class="fs-5" id="sumPrice">Rp0</b></div>
                        <?php if ($u && $u['role'] !== 'customer'): ?>
                            <div class="alert alert-info small mb-0">Pemesanan hanya untuk akun Customer. Anda login sebagai <?= role_label($u['role']) ?>.</div>
                        <?php elseif ($isPast): ?>
                            <button class="btn btn-secondary w-100" disabled>Acara sudah berlangsung</button>
                        <?php else: ?>
                            <button class="btn btn-primary btn-lg w-100" id="btnCheckout" disabled><?= $u ? 'Lanjut Checkout' : 'Masuk & Pesan' ?> <i class="bi bi-arrow-right"></i></button>
                            <?php if (! $u): ?><div class="small text-muted text-center mt-2">Anda akan diminta login, lalu langsung kembali ke checkout.</div><?php endif ?>
                        <?php endif ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if ($related): ?>
        <h2 class="h5 fw-bold mt-5 mb-3">Event serupa</h2>
        <div class="row g-4">
            <?php foreach ($related as $e): ?><div class="col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const form = document.getElementById('ticketForm');
    const fmt = n => 'Rp' + n.toLocaleString('id-ID');
    function recalc() {
        let q = 0, total = 0;
        form.querySelectorAll('.ticket-option').forEach(o => {
            const inp = o.querySelector('input');
            if (!inp) return;
            const v = +inp.value;
            q += v; total += v * +o.dataset.price;
            o.classList.toggle('selected', v > 0);
            o.querySelector('[data-step="-1"]').disabled = v <= 0;
            o.querySelector('[data-step="1"]').disabled = v >= +inp.max;
        });
        document.getElementById('sumQty').textContent = q;
        document.getElementById('sumPrice').textContent = fmt(total);
        const btn = document.getElementById('btnCheckout');
        if (btn) btn.disabled = q === 0;
    }
    form.addEventListener('click', e => {
        const b = e.target.closest('[data-step]');
        if (!b) return;
        const inp = b.parentElement.querySelector('input');
        inp.value = Math.min(+inp.max, Math.max(0, +inp.value + +b.dataset.step));
        recalc();
    });
    // hanya kirim kategori yang dipilih agar URL checkout rapi
    form.addEventListener('submit', () => form.querySelectorAll('input[type=number]').forEach(i => { if (+i.value === 0) i.disabled = true; }));
    recalc();
})();
</script>
<?= $this->endSection() ?>
