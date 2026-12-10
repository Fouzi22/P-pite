<?php
use Pepite\Auth;
use Pepite\I18n;

$u = Auth::user();
$active = $meta['active'] ?? '';
$cats = nav_categories();
$chev = icon('chev', 'chev');
$publishHref = $u && $u['role'] === 'developer' ? href('/dev') : href('/inscription', ['role' => 'developer']);
?>
<header class="hd">
  <div class="w hd-in">
    <a class="logo" href="<?= href('/') ?>" aria-label="Pépite, <?= e(t('nav.home')) ?>"><?= logo_mark() ?><b>Pépite</b></a>

    <nav class="mn" aria-label="<?= e(t('nav.main')) ?>">
      <a class="mi" href="<?= href('/') ?>"<?= $active === 'home' ? ' aria-current="page"' : '' ?>><?= e(t('nav.discover')) ?></a>
      <details class="dd">
        <summary class="mi"><?= e(t('nav.categories')) ?><?= $chev ?></summary>
        <div class="mega">
          <div>
            <div class="mh"><?= e(t('nav.all_categories')) ?></div>
            <div class="mc">
              <?php foreach ($cats as $c): ?>
              <a class="cat" href="<?= href('/catalogue', ['cat' => $c['slug']]) ?>"><i><?= icon($c['icon']) ?></i><span><b><?= e($c['name']) ?></b></span></a>
              <?php endforeach; ?>
            </div>
          </div>
          <a class="pick" href="<?= href('/inscription', ['role' => 'developer']) ?>" style="--c:#405bd5">
            <span class="tag ed"><?= icon('sparkle') ?><?= e(t('nav.mega.badge')) ?></span>
            <b><?= e(t('nav.mega.title')) ?></b>
            <span class="d"><?= e(t('nav.mega.text')) ?></span>
            <span class="go"><?= e(t('nav.mega.cta')) ?> <span class="fl">→</span></span>
          </a>
        </div>
      </details>
      <a class="mi" href="<?= href('/catalogue', ['tri' => 'recents']) ?>"<?= $active === 'catalogue' ? ' aria-current="page"' : '' ?>><?= e(t('nav.new')) ?></a>
      <a class="mi x2" href="<?= $publishHref ?>"><?= e(t('nav.developers')) ?></a>
    </nav>
    <span class="sp"></span>

    <details class="dd">
      <summary class="ibtn" aria-label="<?= e(t('search.label')) ?>"><?= icon('search') ?></summary>
      <div class="pop-s">
        <form class="srch" role="search" action="<?= href('/catalogue') ?>" method="get">
          <?= icon('search') ?>
          <label class="sr" for="hq"><?= e(t('search.label')) ?></label>
          <input id="hq" name="q" type="search" placeholder="<?= e(t('search.placeholder')) ?>" autocomplete="off" maxlength="100">
          <button type="submit"><?= e(t('search.submit')) ?></button>
        </form>
      </div>
    </details>

    <?= Pepite\View::partial('partials/lang-menu') ?>

    <?php if ($u): ?>
    <details class="dd acc">
      <summary aria-label="<?= e(t('nav.account')) ?>"><span class="av"><?= e(user_initial($u)) ?></span><span class="nm"><?= e($u['display_name']) ?></span><?= $chev ?></summary>
      <div class="menu">
        <div class="mhd"><b><?= e($u['display_name']) ?></b><small><?= e(role_label($u['role'])) ?></small></div>
        <a class="with-ic" href="<?= href(Auth::homePath()) ?>"><?= icon('grid') ?><span><?= e(t('nav.my_space')) ?></span></a>
        <a class="with-ic" href="<?= href('/compte/profil') ?>"><?= icon('user') ?><span><?= e(t('nav.profile')) ?></span></a>
        <form method="post" action="<?= href('/deconnexion') ?>"><?= csrf_field() ?><button class="mlink" type="submit"><?= icon('logout') ?><span><?= e(t('nav.logout')) ?></span></button></form>
      </div>
    </details>
    <?php else: ?>
    <a class="mi x-desk" href="<?= href('/connexion') ?>"><?= e(t('nav.login')) ?></a>
    <a class="btn p sm x-desk" href="<?= $publishHref ?>"><?= e(t('nav.publish')) ?></a>
    <?php endif; ?>

    <details class="mnav">
      <summary class="ibtn burger" aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu') ?></summary>
      <div class="mnav-bg" data-close-details></div>
      <div class="mnav-panel" role="dialog" aria-modal="true" aria-label="<?= e(t('nav.menu')) ?>">
        <div class="hdr">
          <a class="logo" href="<?= href('/') ?>"><?= logo_mark() ?><b>Pépite</b></a>
          <button class="ib" type="button" data-close-details aria-label="<?= e(t('common.close')) ?>"><?= icon('close') ?></button>
        </div>
        <div>
          <div class="mh"><?= e(t('nav.language')) ?></div>
          <nav class="langs" aria-label="<?= e(t('nav.language')) ?>">
            <?php foreach (I18n::LANGS as $code => $l): ?>
            <a href="<?= e(I18n::switchUrl($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"<?= $code === I18n::lang() ? ' aria-current="true"' : '' ?>><?= e($l['name']) ?></a>
            <?php endforeach; ?>
          </nav>
        </div>
        <nav class="dn" aria-label="<?= e(t('nav.main')) ?>">
          <a href="<?= href('/') ?>"><?= e(t('nav.discover')) ?></a>
          <a href="<?= href('/catalogue', ['tri' => 'recents']) ?>"><?= e(t('nav.new')) ?></a>
          <a href="<?= $publishHref ?>"><?= e(t('nav.developers')) ?></a>
          <?php if ($u): ?>
          <a href="<?= href(Auth::homePath()) ?>"><?= e(t('nav.my_space')) ?></a>
          <a href="<?= href('/compte/profil') ?>"><?= e(t('nav.profile')) ?></a>
          <?php endif; ?>
        </nav>
        <div>
          <div class="mh"><?= e(t('nav.categories')) ?></div>
          <div class="mc">
            <?php foreach ($cats as $c): ?>
            <a class="cat" href="<?= href('/catalogue', ['cat' => $c['slug']]) ?>"><i><?= icon($c['icon']) ?></i><span><b><?= e($c['name']) ?></b></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="dr-acts">
          <?php if ($u): ?>
          <form method="post" action="<?= href('/deconnexion') ?>"><?= csrf_field() ?><button class="btn s" type="submit"><?= e(t('nav.logout')) ?></button></form>
          <?php else: ?>
          <a class="btn s" href="<?= href('/connexion') ?>"><?= e(t('nav.login')) ?></a>
          <a class="btn p" href="<?= $publishHref ?>"><?= e(t('nav.publish')) ?></a>
          <?php endif; ?>
        </div>
      </div>
    </details>
  </div>
</header>
