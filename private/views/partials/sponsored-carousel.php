<?php
// Rangée « Sponsorisé » de l'accueil : emplacements payants, toujours signalés comme tels.
?>
<section class="sec spx" data-car="sp" aria-roledescription="carousel" aria-label="<?= e(t('home.sponsored')) ?>" data-pause="<?= e(t('carousel.pause')) ?>" data-play="<?= e(t('carousel.play')) ?>">
  <div class="sh">
    <div><h2><?= e(t('boost.home.title')) ?></h2><p><span class="tag sp"><?= e(t('home.sponsored')) ?></span> <?= e(t('boost.home.note')) ?></p></div>
    <div class="ctl-r">
      <a href="<?= href('/sponsorise') ?>"><?= e(t('footer.sponsored')) ?></a>
      <?php if (count($items) > 1): ?>
      <button class="ib" type="button" data-car-act="prev" aria-label="<?= e(t('carousel.prev')) ?>"><span class="fl"><?= icon('chev-l') ?></span></button>
      <button class="ib" type="button" data-car-act="next" aria-label="<?= e(t('carousel.next')) ?>"><span class="fl"><?= icon('chev-r') ?></span></button>
      <button class="ib pz" type="button" data-car-act="pause" aria-label="<?= e(t('carousel.pause')) ?>"><span class="i-pause"><?= icon('pause') ?></span><span class="i-play"><?= icon('play-o') ?></span></button>
      <?php endif; ?>
    </div>
  </div>
  <div class="sp-track" data-track tabindex="0">
    <?php foreach ($items as $p):
        $store = in_array('android', $p['platforms'], true) ? 'android' : (in_array('ios', $p['platforms'], true) ? 'ios' : 'web'); ?>
    <article class="ss" style="--c:<?= e($p['accent_color']) ?>" role="group" aria-roledescription="slide">
      <div class="ss-txt">
        <span class="tag sp"><?= e(t('home.sponsored')) ?></span>
        <div class="cid"><?= project_logo($p, 48) ?><div><h3><a href="<?= href('/projet/' . $p['slug']) ?>"><?= e($p['name']) ?></a></h3><small><?= e(t('project.by', ['s' => $p['studio']])) ?></small></div></div>
        <p class="pitch"<?= lang_attr($p['tagline_lang']) ?>><?= e($p['tagline']) ?></p>
        <div class="cf"><?= platform_chips($p) ?></div>
        <div class="s-acts">
          <a class="btn p sm" href="<?= href('/projet/' . $p['slug']) ?>"><?= e(t('project.see')) ?></a>
          <a class="btn s sm" href="<?= out_url($p, $store) ?>" target="_blank" rel="nofollow noopener sponsored"><?= icon($store === 'web' ? 'web' : ($store === 'android' ? 'play' : 'store')) ?><span><?= e(t('out.short.' . $store)) ?></span></a>
        </div>
      </div>
      <div class="ss-vis"><?= Pepite\View::partial('partials/visual', ['p' => $p]) ?></div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if (count($items) > 1): ?><div class="prog" aria-hidden="true"><i></i></div><?php endif; ?>
</section>
