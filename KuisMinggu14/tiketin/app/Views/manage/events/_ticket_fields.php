<?php
/** Field form kategori tiket. @var array|null $t  @var array $e  @var callable $dt */
$id  = $t['id'] ?? 'new';
$def = static fn (string $k, $d = '') => $t === null ? old($k, $d) : ($t[$k] ?? $d);
$eventStart = $e['event_date'] . ' ' . $e['start_time'];
?>
<div class="col-md-4">
    <label class="form-label small" for="tn<?= $id ?>">Nama kategori</label>
    <input class="form-control" id="tn<?= $id ?>" name="ticket_name" value="<?= esc($def('ticket_name')) ?>" placeholder="Early Bird / Regular / VIP" required>
</div>
<div class="col-md-4">
    <label class="form-label small" for="tp<?= $id ?>">Harga (Rp)</label>
    <input type="number" min="0" step="1000" class="form-control" id="tp<?= $id ?>" name="price" value="<?= esc($def('price', 0)) ?>" required>
</div>
<div class="col-md-2">
    <label class="form-label small" for="tq<?= $id ?>">Kuota</label>
    <input type="number" min="1" class="form-control" id="tq<?= $id ?>" name="quota" value="<?= esc($def('quota', 100)) ?>" required>
</div>
<div class="col-md-2">
    <label class="form-label small" for="tm<?= $id ?>">Maks/pesanan</label>
    <input type="number" min="1" max="10" class="form-control" id="tm<?= $id ?>" name="max_per_order" value="<?= esc($def('max_per_order', 5)) ?>" required>
</div>
<div class="col-md-4">
    <label class="form-label small" for="ts<?= $id ?>">Mulai dijual</label>
    <input type="datetime-local" class="form-control" id="ts<?= $id ?>" name="sale_start" value="<?= esc($t ? $dt($t['sale_start']) : old('sale_start', date('Y-m-d\TH:i'))) ?>" required>
</div>
<div class="col-md-4">
    <label class="form-label small" for="te<?= $id ?>">Ditutup</label>
    <input type="datetime-local" class="form-control" id="te<?= $id ?>" name="sale_end" value="<?= esc($t ? $dt($t['sale_end']) : old('sale_end', $dt($eventStart))) ?>" max="<?= $dt($eventStart) ?>" required>
</div>
<div class="col-md-4">
    <label class="form-label small" for="tst<?= $id ?>">Status</label>
    <select class="form-select" id="tst<?= $id ?>" name="status">
        <option value="active">Aktif dijual</option>
        <option value="inactive" <?= $def('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
    </select>
</div>
<div class="col-12">
    <label class="form-label small" for="td<?= $id ?>">Keterangan (opsional)</label>
    <input class="form-control" id="td<?= $id ?>" name="description" value="<?= esc($def('description')) ?>" placeholder="Fasilitas yang didapat">
</div>
