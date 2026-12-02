<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 18px; }
    body { font-family: Helvetica, Arial, sans-serif; color: #1E1B4B; font-size: 11px; }
    .ticket { border: 1px solid #DDD8EE; border-radius: 14px; overflow: hidden; }
    .band { background: <?= esc($t['category_color']) ?>; height: 8px; }
    table.layout { width: 100%; border-collapse: collapse; }
    td.main { padding: 16px 20px; vertical-align: top; }
    td.stub { width: 200px; padding: 16px; text-align: center; vertical-align: top; border-left: 2px dashed #CFC8E6; background: #FAF8FF; }
    .brand { font-size: 18px; font-weight: bold; color: #5B21B6; }
    .cat { color: <?= esc($t['category_color']) ?>; font-weight: bold; text-transform: uppercase; font-size: 9px; letter-spacing: 1px; margin-top: 12px; }
    h1 { font-size: 20px; margin: 2px 0 14px; }
    .kv { width: 100%; border-collapse: collapse; }
    .kv td { padding: 0 8px 9px 0; vertical-align: top; width: 50%; }
    .k { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #6B7280; font-weight: bold; }
    .v { font-size: 12px; font-weight: bold; margin-top: 2px; }
    .mono { font-family: Courier, monospace; }
    .status { display: inline-block; padding: 3px 10px; border-radius: 10px; font-weight: bold; font-size: 10px; color: #fff; background: <?= $t['status'] === 'valid' ? '#059669' : '#6B7280' ?>; }
    .note { margin-top: 10px; font-size: 9px; color: #6B7280; }
</style>
</head>
<body>
<div class="ticket">
    <div class="band"></div>
    <table class="layout"><tr>
        <td class="main">
            <table style="width:100%"><tr>
                <td class="brand">TIKETIN <span style="font-size:10px;color:#6B7280;font-weight:normal">E-TICKET</span></td>
                <td style="text-align:right"><span class="status"><?= strtoupper(\App\Models\ETicketModel::STATUS_LABELS[$t['status']][0]) ?></span></td>
            </tr></table>
            <div class="cat"><?= esc($t['category_name']) ?></div>
            <h1><?= esc($t['event_name']) ?></h1>
            <table class="kv">
                <tr><td><div class="k">Nama Peserta</div><div class="v"><?= esc($t['attendee_name']) ?></div></td>
                    <td><div class="k">Kategori Tiket</div><div class="v"><?= esc($t['ticket_name']) ?></div></td></tr>
                <tr><td><div class="k">Tanggal</div><div class="v"><?= tgl($t['event_date']) ?></div></td>
                    <td><div class="k">Waktu</div><div class="v"><?= jam($t['start_time']) ?> - <?= jam($t['end_time']) ?> WIB</div></td></tr>
                <tr><td colspan="2"><div class="k">Lokasi</div><div class="v"><?= esc($t['venue']) ?></div><div><?= esc($t['address']) ?>, <?= esc($t['city']) ?></div></td></tr>
                <tr><td><div class="k">Nomor Tiket</div><div class="v mono"><?= esc($t['ticket_code']) ?></div></td>
                    <td><div class="k">Nomor Booking</div><div class="v mono"><?= esc($t['booking_code']) ?></div></td></tr>
            </table>
            <div class="note">Satu tiket berlaku untuk satu peserta dan satu kali check-in. Tiket yang sudah dipindai tidak dapat digunakan kembali. Diterbitkan <?= tgl($t['issued_at'], false, true) ?>.</div>
        </td>
        <td class="stub">
            <div class="k" style="margin-bottom:8px">Tunjukkan saat masuk</div>
            <img src="<?= $t['qr'] ?>" style="width:170px;height:170px" alt="QR">
            <div class="v mono" style="margin-top:6px;font-size:14px"><?= esc($t['ticket_code']) ?></div>
            <?php if ($t['used_at']): ?><div class="note">Check-in: <?= tgl($t['used_at'], false, true) ?></div><?php endif ?>
        </td>
    </tr></table>
</div>
</body>
</html>
