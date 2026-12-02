<?php
$e      = $event;
$errors = session()->getFlashdata('errors') ?? [];
$val    = static fn (string $f, $default = '') => old($f, $e[$f] ?? $default);
$inv    = static fn (string $f) => isset($errors[$f]) ? 'is-invalid' : '';
?>
<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?><a href="<?= base_url('manage/events') ?>">Kelola Event</a> / <?= $e ? 'Edit' : 'Baru' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>

<form action="<?= base_url($e ? 'manage/events/' . $e['id'] : 'manage/events') ?>" method="post" enctype="multipart/form-data" class="row g-4" novalidate>
    <?= csrf_field() ?>
    <?php if ($e): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>

    <div class="col-xl-8">
        <div class="card mb-4">
            <div class="card-header">Informasi Acara</div>
            <div class="card-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="event_name">Nama event</label>
                    <input class="form-control <?= $inv('event_name') ?>" id="event_name" name="event_name" value="<?= esc($val('event_name')) ?>" required>
                    <div class="invalid-feedback"><?= esc($errors['event_name'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="category_id">Kategori</label>
                    <select class="form-select <?= $inv('category_id') ?>" id="category_id" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) $val('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                    </select>
                    <div class="invalid-feedback"><?= esc($errors['category_id'] ?? '') ?></div>
                </div>
                <?php if ($organizers): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="organizer_id">Organizer penanggung jawab</label>
                        <select class="form-select" id="organizer_id" name="organizer_id">
                            <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) $val('organizer_id') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name'] . ($o['organization'] ? ' · ' . $o['organization'] : '')) ?></option><?php endforeach ?>
                        </select>
                    </div>
                <?php endif ?>
                <div class="col-12">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea class="form-control <?= $inv('description') ?>" id="description" name="description" rows="6" required><?= esc($val('description')) ?></textarea>
                    <div class="invalid-feedback"><?= esc($errors['description'] ?? '') ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Jadwal & Lokasi</div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="event_date">Tanggal</label>
                    <input type="date" class="form-control <?= $inv('event_date') ?>" id="event_date" name="event_date" value="<?= esc($val('event_date')) ?>" <?= $e ? '' : 'min="' . date('Y-m-d') . '"' ?> required>
                    <div class="invalid-feedback"><?= esc($errors['event_date'] ?? '') ?></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="start_time">Jam mulai</label>
                    <input type="time" class="form-control <?= $inv('start_time') ?>" id="start_time" name="start_time" value="<?= esc(substr((string) $val('start_time'), 0, 5)) ?>" required>
                    <div class="invalid-feedback"><?= esc($errors['start_time'] ?? '') ?></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="end_time">Jam selesai</label>
                    <input type="time" class="form-control <?= $inv('end_time') ?>" id="end_time" name="end_time" value="<?= esc(substr((string) $val('end_time'), 0, 5)) ?>" required>
                    <div class="invalid-feedback"><?= esc($errors['end_time'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="venue">Nama venue</label>
                    <input class="form-control <?= $inv('venue') ?>" id="venue" name="venue" value="<?= esc($val('venue')) ?>" required>
                    <div class="invalid-feedback"><?= esc($errors['venue'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="city">Kota</label>
                    <input class="form-control <?= $inv('city') ?>" id="city" name="city" value="<?= esc($val('city')) ?>" required>
                    <div class="invalid-feedback"><?= esc($errors['city'] ?? '') ?></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="address">Alamat lengkap</label>
                    <input class="form-control <?= $inv('address') ?>" id="address" name="address" value="<?= esc($val('address')) ?>" required>
                    <div class="invalid-feedback"><?= esc($errors['address'] ?? '') ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header">Poster</div>
            <div class="card-body">
                <div id="posterPreview" class="mb-3"><?= $e ? view('partials/poster', ['e' => $e + ['category_color' => '#6D28D9', 'category_icon' => 'bi-image'], 'chip' => false]) : '<div class="poster d-grid text-muted" style="place-items:center;border-radius:1rem;background:#F3F1FA"><span><i class="bi bi-image fs-1"></i></span></div>' ?></div>
                <input type="file" class="form-control <?= $inv('poster') ?>" name="poster" id="poster" accept="image/jpeg,image/png,image/webp">
                <div class="invalid-feedback"><?= esc($errors['poster'] ?? '') ?></div>
                <div class="form-text">JPG/PNG/WEBP, maks. 2 MB. Rasio 16:10 disarankan. Tanpa poster, sistem menampilkan poster otomatis berwarna kategori.</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body d-grid gap-2">
                <button class="btn btn-primary btn-lg"><?= $e ? 'Simpan Perubahan' : 'Simpan sebagai Draft' ?></button>
                <a href="<?= base_url($e ? 'manage/events/' . $e['id'] : 'manage/events') ?>" class="btn btn-light">Batal</a>
                <?php if (! $e): ?><div class="small text-muted"><i class="bi bi-info-circle"></i> Setelah disimpan, tambahkan kategori tiket lalu <?= current_user()['role'] === 'admin' ? 'publikasikan' : 'ajukan publikasi ke admin' ?>.</div><?php endif ?>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('poster').addEventListener('change', e => {
    const f = e.target.files[0];
    if (!f) return;
    document.getElementById('posterPreview').innerHTML = `<div class="poster" style="border-radius:1rem"><img src="${URL.createObjectURL(f)}" alt="Pratinjau poster"></div>`;
});
</script>
<?= $this->endSection() ?>
