<?php
// Aperçu d'un projet : capture portrait dans un téléphone, capture paysage dans une fenêtre de navigateur,
// sinon image de couverture, sinon logo seul mis en scène.
$im = $p['image'] ?? null;
$host = '';
foreach (['website_url', 'android_url', 'ios_url'] as $k) {
    if (!empty($p[$k])) {
        $host = (string) parse_url($p[$k], PHP_URL_HOST);
        break;
    }
}
$lazy = ($eager ?? false) ? 'eager' : 'lazy';
?>
<?php if ($im && (int) $im['height'] > (int) $im['width']): ?>
  <div class="phone"><img src="<?= upload_url($im['path']) ?>" alt="" width="<?= (int) $im['width'] ?>" height="<?= (int) $im['height'] ?>" loading="<?= $lazy ?>" decoding="async"></div>
<?php elseif ($im): ?>
  <div class="brw"><div class="bar"><i></i><i></i><i></i><span class="url"><?= e($host) ?></span></div><img src="<?= upload_url($im['path']) ?>" alt="" width="<?= (int) $im['width'] ?>" height="<?= (int) $im['height'] ?>" loading="<?= $lazy ?>" decoding="async"></div>
<?php elseif (!empty($p['cover_path'])): ?>
  <img class="cover" src="<?= upload_url($p['cover_path']) ?>" alt="" loading="<?= $lazy ?>" decoding="async">
<?php else: ?>
  <div class="lo"><?= project_logo($p, 92) ?></div>
<?php endif; ?>
