<?php
$popular = array_filter(array_map('trim', explode('|', t('home.popular_terms'))));
?>
<div class="w">
  <section class="intro">
    <h1><?= e(t('home.h1')) ?></h1>
    <div>
      <p class="sub"><?= e(t('home.sub')) ?></p>
      <form class="srch" role="search" action="<?= href('/catalogue') ?>" method="get">
        <?= icon('search') ?>
        <label class="sr" for="q"><?= e(t('search.label')) ?></label>
        <input id="q" name="q" type="search" placeholder="<?= e(t('search.placeholder')) ?>" autocomplete="off" maxlength="100">
        <button type="submit"><?= e(t('search.submit')) ?></button>
      </form>
      <div class="pop"><span><?= e(t('home.popular')) ?></span>
        <?php foreach ($popular as $term): ?><a href="<?= href('/catalogue', ['q' => $term]) ?>"><?= e($term) ?></a><?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php if ($editorial): ?>
    <?= Pepite\View::partial('partials/editorial-carousel', ['items' => $editorial]) ?>
  <?php elseif (!$latest): ?>
  <section class="soon-panel" aria-labelledby="soon-t">
    <?= logo_mark() ?>
    <div>
      <h2 id="soon-t"><?= e(t('home.opening.title')) ?></h2>
      <p><?= e(t('home.opening.text')) ?></p>
      <a class="btn p" href="<?= href('/inscription', ['role' => 'developer']) ?>"><?= e(t('home.opening.cta')) ?></a>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($sponsored): ?>
    <?= Pepite\View::partial('partials/sponsored-carousel', ['items' => $sponsored]) ?>
  <?php endif; ?>

  <?php if ($latest): ?>
  <section class="sec" aria-labelledby="new-t">
    <div class="sh"><div><h2 id="new-t"><?= e(t('home.latest')) ?></h2><p><?= e(t('home.latest_sub')) ?></p></div><a href="<?= href('/catalogue', ['tri' => 'recent']) ?>"><?= e(t('common.see_all')) ?> <span class="fl">→</span></a></div>
    <div class="grid">
      <?php foreach ($latest as $p): ?><?= Pepite\View::partial('partials/card', ['p' => $p, 'favIds' => $favIds]) ?><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="sec" aria-labelledby="cats-t">
    <div class="sh"><h2 id="cats-t"><?= e(t('home.categories')) ?></h2><a href="<?= href('/catalogue') ?>"><?= e(t('common.see_all')) ?> <span class="fl">→</span></a></div>
    <div class="cats">
      <?php foreach ($categories as $c): ?>
      <a class="cat" href="<?= href('/catalogue', ['cat' => $c['slug']]) ?>"><i><?= icon($c['icon']) ?></i><span><b><?= e($c['name']) ?></b><small><?= e(tp('n.projects', $c['count'])) ?></small></span></a>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<section class="devb">
  <div class="w">
    <div><h2><?= e(t('home.dev.title')) ?></h2><p><?= e(t('home.dev.text')) ?></p></div>
    <div class="acts">
      <a class="btn s" href="<?= href('/inscription', ['role' => 'developer']) ?>"><?= e(t('home.dev.cta')) ?></a>
      <a class="btn o" href="<?= href('/sponsorise') ?>"><?= e(t('home.dev.boost')) ?></a>
    </div>
  </div>
</section>
