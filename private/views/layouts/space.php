<?php
use Pepite\Auth;

$u = Auth::user();
$items = (function (string $role) { return require PRIVATE_DIR . '/views/partials/space-nav.php'; })($u['role']);
$active = $meta['active'] ?? '';
?>
<?= Pepite\View::partial('partials/head', ['meta' => $meta]) ?>
<body>
<a class="sr" href="#contenu"><?= e(t('common.skip')) ?></a>
<div class="app">
<?= Pepite\View::partial('partials/header', ['meta' => $meta]) ?>
<div class="w space">
  <aside class="side" aria-label="<?= e(t('space.' . $u['role'])) ?>">
    <div class="who-b"><span class="av"><?= e(user_initial($u)) ?></span><span><b><?= e($u['display_name']) ?></b><small><?= e(t('space.' . $u['role'])) ?></small></span></div>
    <?php foreach ($items as [$key, $path, $ic]): ?>
      <?php if ($path === null): ?>
      <span class="soon"><?= icon($ic) ?><span><?= e(t('menu.' . $key)) ?></span><span class="badge-soon"><?= e(t('common.soon')) ?></span></span>
      <?php else: ?>
      <a href="<?= href($path) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e(t('menu.' . $key)) ?></span></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </aside>
  <div>
    <div class="mtabs-w"><nav class="mtabs" aria-label="<?= e(t('space.' . $u['role'])) ?>">
      <?php foreach ($items as [$key, $path, $ic]): if ($path === null) { continue; } ?>
      <a href="<?= href($path) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e(t('menu.' . $key)) ?></a>
      <?php endforeach; ?>
    </nav></div>
    <main id="contenu">
      <?= Pepite\View::partial('partials/flashes', ['flashes' => $flashes]) ?>
      <?= $content ?>
    </main>
  </div>
</div>
<?= Pepite\View::partial('partials/footer') ?>
</div>
</body>
</html>
