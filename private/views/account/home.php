<div class="sm-head"><div><h1><?= e(t('space.client.favorites')) ?></h1><p><?= e(t('space.client.favorites_sub')) ?></p></div></div>
<?php if ($items): ?>
<div class="grid g3 fav-grid">
  <?php foreach ($items as $p): ?><?= Pepite\View::partial('partials/card', ['p' => $p, 'favIds' => $favIds]) ?><?php endforeach; ?>
</div>
<?php else: ?>
<div class="big-empty">
  <span class="ill"><?= icon('heart') ?></span>
  <h2><?= e(t('space.client.empty_title')) ?></h2>
  <p><?= e(t('space.client.empty_text')) ?></p>
  <a class="btn p" href="<?= href('/catalogue') ?>"><?= e(t('nav.explore')) ?></a>
</div>
<?php endif; ?>
