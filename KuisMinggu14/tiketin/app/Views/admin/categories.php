<?= $this->extend('layouts/panel') ?>
<?= $this->section('breadcrumb') ?>Administrasi<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-card align-middle mb-0">
                    <thead><tr><th>Kategori</th><th>Deskripsi</th><th class="text-center">Event</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><span class="d-inline-grid rounded-3 text-white me-2 align-middle" style="width:36px;height:36px;place-items:center;background:<?= esc($c['color']) ?>"><i class="bi <?= esc($c['icon']) ?>"></i></span><b><?= esc($c['category_name']) ?></b></td>
                            <td class="small text-muted"><?= esc($c['description'] ?? '') ?></td>
                            <td class="text-center"><?= $c['event_count'] ?></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#cat<?= $c['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <form method="post" action="<?= base_url('admin/categories/' . $c['id']) ?>" class="d-inline" data-confirm="Hapus kategori <?= esc($c['category_name']) ?>?">
                                    <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <form method="post" action="<?= base_url('admin/categories') ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-header">Tambah Kategori</div>
            <div class="card-body"><?= view('admin/_category_fields', ['c' => null]) ?></div>
            <div class="card-footer bg-white"><button class="btn btn-primary w-100">Simpan</button></div>
        </form>
    </div>
</div>
<?php foreach ($categories as $c): ?>
    <div class="modal fade" id="cat<?= $c['id'] ?>" tabindex="-1"><div class="modal-dialog"><form method="post" action="<?= base_url('admin/categories/' . $c['id']) ?>" class="modal-content">
        <?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
        <div class="modal-header"><h5 class="modal-title">Edit Kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><?= view('admin/_category_fields', ['c' => $c]) ?></div>
        <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
    </form></div></div>
<?php endforeach ?>
<?= $this->endSection() ?>
