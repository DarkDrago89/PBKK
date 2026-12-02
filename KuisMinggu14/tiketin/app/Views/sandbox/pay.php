<!doctype html>
<html lang="id">
<head><?= $this->include('layouts/head') ?></head>
<body style="background:#EEF2F7">
<div class="sandbox-bar text-center py-2"><i class="bi bi-cone-striped me-1"></i>MODE SANDBOX: simulasi payment gateway, tidak ada uang sungguhan yang ditransfer</div>
<div class="container py-5" style="max-width:520px">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center gap-2 fw-bold fs-4" style="color:#0F766E"><i class="bi bi-shield-fill-check"></i>TiketPay</div>
        <div class="small text-muted">Secure Payment Gateway</div>
    </div>
    <div class="card shadow-sm" style="border-radius:1.25rem">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between small text-muted mb-1"><span>Merchant</span><span>TIKETIN</span></div>
            <div class="d-flex justify-content-between small text-muted mb-1"><span>Order ID</span><span class="mono"><?= esc($booking['booking_code']) ?></span></div>
            <div class="d-flex justify-content-between small text-muted mb-3"><span>Referensi</span><span class="mono"><?= esc($payment['payment_reference']) ?></span></div>
            <div class="text-center py-3 border-top border-bottom">
                <div class="small text-muted">Total Tagihan</div>
                <div class="display-6 fw-bold tabular"><?= rupiah($payment['amount']) ?></div>
                <div class="small text-muted">Bayar sebelum <?= tgl($booking['expired_at'], false, true) ?> · sisa <span class="countdown fw-bold" data-deadline="<?= strtotime($booking['expired_at']) * 1000 ?>">--:--</span></div>
            </div>

            <div class="text-center my-4">
                <div class="fw-bold mb-2"><i class="bi <?= esc($method['icon'] ?? 'bi-credit-card') ?> me-1"></i><?= esc($method['label']) ?></div>
                <?php if ($payment['payment_method'] === 'qris'): ?>
                    <img src="<?= (new \App\Services\QRCodeService())->dataUri('00020101021226TIKETPAY-SANDBOX-' . $payment['payment_reference']) ?>" alt="QRIS" style="width:190px">
                    <div class="small text-muted">Scan QRIS dengan aplikasi bank / e-wallet</div>
                <?php elseif ($payment['va_number']): ?>
                    <div class="small text-muted"><?= $payment['payment_method'] === 'transfer' ? 'Transfer ke rekening' : 'Nomor Virtual Account' ?></div>
                    <div class="fs-4 fw-bold mono"><?= esc($payment['va_number']) ?></div>
                <?php else: ?>
                    <div class="small text-muted">Anda akan diarahkan ke aplikasi <?= esc($method['label']) ?> untuk konfirmasi.</div>
                <?php endif ?>
            </div>

            <?php if ($payment['payment_status'] !== 'pending'): ?>
                <div class="alert alert-secondary text-center">Transaksi ini sudah berstatus <b><?= esc($payment['payment_status']) ?></b>.</div>
            <?php elseif ($payment['payment_method'] === 'transfer'): ?>
                <form method="post"><?= csrf_field() ?>
                    <button name="action" value="confirm" class="btn btn-success btn-lg w-100">Saya Sudah Transfer</button>
                </form>
                <div class="small text-muted text-center mt-2">Transfer manual diverifikasi admin TIKETIN (menu Pemesanan → Verifikasi).</div>
            <?php else: ?>
                <div class="small-caps text-center mb-2">Simulasikan hasil pembayaran</div>
                <form method="post" class="d-grid gap-2"><?= csrf_field() ?>
                    <button name="action" value="pay" class="btn btn-success btn-lg"><i class="bi bi-check2-circle me-1"></i>Bayar Sekarang (Berhasil)</button>
                    <button name="action" value="fail" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Simulasikan Gagal</button>
                </form>
                <div class="small text-muted mt-3"><i class="bi bi-info-circle"></i> Tombol ini membuat notifikasi webhook bertanda tangan HMAC-SHA256 yang diproses sama persis seperti callback dari gateway sungguhan (cek signature → nominal → status → idempotensi).</div>
            <?php endif ?>
        </div>
    </div>
    <div class="text-center mt-3"><a href="<?= base_url('customer/bookings/' . $booking['booking_code']) ?>" class="small">← Kembali ke TIKETIN</a></div>
</div>
<?= view('partials/countdown_js') ?>
</body>
</html>
