<?php $a = $attendance; $today = $event['event_date'] === date('Y-m-d'); ?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('officer') ?>">Check-in</a> / <?= tgl($event['event_date']) ?> · <?= esc($event['venue']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>

<?php if (! $today): ?>
    <div class="alert alert-warning"><i class="bi bi-calendar-x me-1"></i>Acara ini berlangsung pada <b><?= tgl($event['event_date']) ?></b>. Pemindaian tetap mencatat hasil, tetapi tiket hanya bisa check-in pada hari acara.</div>
<?php endif ?>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-camera me-1"></i>Pindai QR Code</span>
                <button class="btn btn-sm btn-outline-primary" id="btnCam" type="button"><i class="bi bi-camera-video"></i> Nyalakan Kamera</button></div>
            <div class="card-body">
                <div id="reader" class="d-grid text-white-50 small" style="place-items:center"><span id="camHint"><i class="bi bi-qr-code-scan fs-1 d-block text-center"></i>Kamera belum aktif</span></div>
                <form method="post" action="<?= base_url('officer/scan/' . $event['id']) ?>" class="mt-3" id="manualForm">
                    <?= csrf_field() ?>
                    <label class="form-label small" for="code">Atau ketik kode tiket / token QR</label>
                    <div class="input-group">
                        <input class="form-control mono" id="code" name="code" placeholder="TX-XXXXXXXX" autocomplete="off" autofocus>
                        <button class="btn btn-primary">Validasi</button>
                    </div>
                    <div class="form-text">Scanner barcode USB juga bisa dipakai: arahkan kursor ke kolom ini lalu pindai.</div>
                </form>
            </div>
        </div>
        <div class="row g-2">
            <?php foreach ([['Hadir', 'checked_in', '#059669'], ['Belum', 'remaining', '#D97706'], ['Ditolak', 'rejected', '#DC2626']] as [$l, $k, $c]): ?>
                <div class="col-4"><div class="card stat text-center"><div class="small text-muted"><?= $l ?></div><div class="val" style="color:<?= $c ?>" id="st-<?= $k ?>"><?= $a[$k] ?></div></div></div>
            <?php endforeach ?>
        </div>
    </div>

    <div class="col-xl-7">
        <div id="resultBox" class="mb-4">
            <?php if ($result): $t = $result['ticket']; ?>
                <?= view('officer/_result', ['status' => $result['status'], 'message' => $result['message'], 't' => $t ? ['code' => $t['ticket_code'], 'name' => $t['attendee_name'], 'category' => $t['ticket_name'], 'booking' => $t['booking_code']] : null]) ?>
            <?php else: ?>
                <div class="scan-result border-secondary-subtle bg-white text-muted text-center" style="border-style:dashed"><i class="bi bi-upc-scan fs-1"></i><div>Hasil validasi akan muncul di sini.</div></div>
            <?php endif ?>
        </div>

        <div class="card">
            <div class="card-header">Riwayat Pemindaian</div>
            <div class="table-responsive">
                <table class="table table-card align-middle small mb-0">
                    <thead><tr><th>Waktu</th><th>Tiket</th><th>Peserta</th><th>Hasil</th><th>Petugas</th></tr></thead>
                    <tbody id="historyBody">
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td class="text-nowrap"><?= date('H:i:s', strtotime($h['checkin_time'])) ?><div class="text-muted"><?= tgl($h['checkin_time'], false) ?></div></td>
                            <td class="mono"><?= esc($h['ticket_code'] ?? mb_strimwidth($h['scanned_code'], 0, 14, '…')) ?></td>
                            <td><?= esc($h['attendee_name'] ?? '-') ?><div class="text-muted"><?= esc($h['ticket_name'] ?? '') ?></div></td>
                            <td><span class="badge <?= $h['status'] === 'success' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $h['status'] === 'success' ? 'Berhasil' : 'Ditolak' ?></span><div class="text-muted" style="max-width:220px"><?= esc($h['note']) ?></div></td>
                            <td><?= esc($h['officer_name']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (! $history): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada pemindaian.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const url = '<?= base_url('officer/scan/' . $event['id']) ?>';
    const form = document.getElementById('manualForm');
    const csrfName = document.querySelector('meta[name=csrf-name]').content;
    let busy = false, lastCode = '', lastAt = 0, scanner = null;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function render(r) {
        const ok = r.status === 'success', t = r.ticket;
        document.getElementById('resultBox').innerHTML = `
          <div class="scan-result ${r.status}">
            <div class="d-flex gap-3 align-items-center">
              <i class="bi ${ok ? 'bi-check-circle-fill' : 'bi-x-octagon-fill'} big"></i>
              <div><div class="fs-4 fw-bold">${ok ? 'TIKET VALID' : 'DITOLAK'}</div><div>${esc(r.message)}</div></div>
            </div>
            ${t ? `<hr><div class="row small"><div class="col-6"><div class="small-caps">Peserta</div><b class="fs-6">${esc(t.name)}</b></div>
              <div class="col-6"><div class="small-caps">Kategori</div><b class="fs-6">${esc(t.category)}</b></div>
              <div class="col-6 mt-2"><div class="small-caps">Kode tiket</div><span class="mono">${esc(t.code)}</span></div>
              <div class="col-6 mt-2"><div class="small-caps">Booking</div><span class="mono">${esc(t.booking)}</span></div></div>` : ''}
          </div>`;
        ['checked_in', 'remaining', 'rejected'].forEach(k => document.getElementById('st-' + k).textContent = r.attendance[k]);
        const row = document.createElement('tr');
        row.innerHTML = `<td>${new Date().toLocaleTimeString('id-ID')}</td><td class="mono">${esc(t ? t.code : '-')}</td><td>${esc(t ? t.name : '-')}</td>
            <td><span class="badge ${ok ? 'text-bg-success' : 'text-bg-danger'}">${ok ? 'Berhasil' : 'Ditolak'}</span><div class="text-muted">${esc(r.message)}</div></td><td>Anda</td>`;
        document.getElementById('historyBody').prepend(row);
        if (navigator.vibrate) navigator.vibrate(ok ? 80 : [60, 60, 60]);
    }

    async function validate(code) {
        if (busy || !code) return;
        // cegah kamera mengirim kode yang sama berulang kali dalam 3 detik
        if (code === lastCode && Date.now() - lastAt < 3000) return;
        busy = true; lastCode = code; lastAt = Date.now();
        try {
            const body = new FormData();
            body.append('code', code);
            body.append(csrfName, form.querySelector(`input[name="${csrfName}"]`).value);
            const res = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (data.csrf) form.querySelector(`input[name="${csrfName}"]`).value = data.csrf;
            render(data);
        } catch (e) {
            alert('Gagal menghubungi server. Coba lagi.');
        } finally { busy = false; }
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        const inp = document.getElementById('code');
        validate(inp.value.trim());
        inp.value = ''; inp.focus();
    });

    document.getElementById('btnCam').addEventListener('click', async () => {
        if (scanner) { await scanner.stop(); scanner = null; document.getElementById('btnCam').innerHTML = '<i class="bi bi-camera-video"></i> Nyalakan Kamera'; return; }
        if (typeof Html5Qrcode === 'undefined') { alert('Library scanner gagal dimuat. Gunakan input manual.'); return; }
        document.getElementById('camHint')?.remove();
        scanner = new Html5Qrcode('reader');
        try {
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 230 }, text => validate(text.trim()));
            document.getElementById('btnCam').innerHTML = '<i class="bi bi-stop-circle"></i> Matikan Kamera';
        } catch (err) {
            scanner = null;
            alert('Kamera tidak dapat diakses: ' + err + '\nGunakan input manual.');
        }
    });
})();
</script>
<?= $this->endSection() ?>
