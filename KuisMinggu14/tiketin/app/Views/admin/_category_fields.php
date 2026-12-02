<?php $id = $c['id'] ?? 'new'; ?>
<div class="mb-3"><label class="form-label" for="cn<?= $id ?>">Nama kategori</label><input class="form-control" id="cn<?= $id ?>" name="category_name" value="<?= esc($c['category_name'] ?? old('category_name')) ?>" required></div>
<div class="row g-2 mb-3">
    <div class="col-8"><label class="form-label" for="ci<?= $id ?>">Ikon <a href="https://icons.getbootstrap.com" target="_blank" class="small fw-normal">(Bootstrap Icons)</a></label><input class="form-control" id="ci<?= $id ?>" name="icon" value="<?= esc($c['icon'] ?? old('icon', 'bi-ticket-perforated')) ?>" required></div>
    <div class="col-4"><label class="form-label" for="cc<?= $id ?>">Warna</label><input type="color" class="form-control form-control-color w-100" id="cc<?= $id ?>" name="color" value="<?= esc($c['color'] ?? old('color', '#6D28D9')) ?>"></div>
</div>
<div><label class="form-label" for="cd<?= $id ?>">Deskripsi</label><input class="form-control" id="cd<?= $id ?>" name="description" value="<?= esc($c['description'] ?? old('description')) ?>"></div>
