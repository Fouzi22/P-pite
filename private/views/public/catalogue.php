<?php $cat = (string) ($_GET['cat'] ?? ''); ?>
<div class="w page-w">
  <div class="sm-head" style="margin-top:28px"><div><h1><?= e(t('catalogue.title')) ?></h1><p><?= e(t('catalogue.sub')) ?></p></div></div>
  <form class="srch" role="search" action="<?= href('/catalogue') ?>" method="get" style="max-width:640px;margin-bottom:14px">
    <?= icon('search') ?>
    <label class="sr" for="cq"><?= e(t('search.label')) ?></label>
    <input id="cq" name="q" type="search" value="<?= e($q) ?>" placeholder="<?= e(t('search.placeholder')) ?>" maxlength="100">
    <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
    <button type="submit"><?= e(t('search.submit')) ?></button>
  </form>
  <nav class="cat-chips" aria-label="<?= e(t('nav.categories')) ?>">
    <a href="<?= href('/catalogue', array_filter(['q' => $q])) ?>"<?= $cat === '' ? ' aria-current="true"' : '' ?>><?= e(t('catalogue.all')) ?></a>
    <?php foreach ($categories as $c): ?>
    <a href="<?= href('/catalogue', array_filter(['q' => $q, 'cat' => $c['slug']])) ?>"<?= $cat === $c['slug'] ? ' aria-current="true"' : '' ?>><?= icon($c['icon']) ?><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="big-empty">
    <span class="ill"><?= icon('compass') ?></span>
    <h2><?= e($q !== '' ? t('catalogue.empty.search', ['q' => $q]) : t('catalogue.empty.title')) ?></h2>
    <p><?= e(t('catalogue.empty.text')) ?></p>
    <a class="btn s" href="<?= href('/inscription', ['role' => 'developer']) ?>"><?= e(t('home.opening.cta')) ?></a>
  </div>
</div>
