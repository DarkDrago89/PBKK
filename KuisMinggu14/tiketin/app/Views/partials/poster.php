<?php
/**
 * Poster event. Bila organizer belum mengunggah poster, tampil "poster art"
 * bergradasi warna kategori + ikon kategori.
 *
 * @var array  $e      baris event (poster, event_name, category_color, category_icon, event_date)
 * @var string $size   '' | 'poster-lg'
 * @var bool   $chip   tampilkan chip tanggal
 */
$color = $e['category_color'] ?? '#6D28D9';
$size  ??= '';
$chip  ??= true;
$mon   = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
?>
<div class="poster <?= $size ?>">
    <?php if (! empty($e['poster'])): ?>
        <img src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" loading="lazy">
    <?php else: ?>
        <div class="poster-art" style="background: linear-gradient(135deg, <?= esc($color) ?> 0%, <?= esc($color) ?>CC 40%, #312E81 100%);">
            <i class="bi <?= esc($e['category_icon'] ?? 'bi-ticket-perforated') ?> icon"></i>
            <div class="t"><?= esc($e['event_name']) ?></div>
        </div>
    <?php endif ?>
    <?php if ($chip && ! empty($e['event_date'])): $ts = strtotime($e['event_date']); ?>
        <div class="date-chip"><?= date('j', $ts) ?><small><?= $mon[(int) date('n', $ts)] ?></small></div>
    <?php endif ?>
</div>
