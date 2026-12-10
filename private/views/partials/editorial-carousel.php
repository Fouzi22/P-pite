<?php $n = count($items); ?>
<section class="car" data-car="ed" aria-roledescription="carousel" aria-label="<?= e(t('home.editorial_carousel')) ?>" data-pause="<?= e(t('carousel.pause')) ?>" data-play="<?= e(t('carousel.play')) ?>">
  <div class="track" data-track tabindex="0">
    <?php foreach ($items as $i => $p):
        $store = in_array('android', $p['platforms'], true) ? 'android' : (in_array('ios', $p['platforms'], true) ? 'ios' : 'web');
    ?>
    <div class="slide" style="--c:<?= e($p['accent_color']) ?>" role="group" aria-roledescription="slide" aria-label="<?= e(t('carousel.of', ['a' => $i + 1, 'b' => $n])) ?>">
      <div class="s-txt">
        <span class="tag ed"><?= icon('star') ?><?= e(t('home.editorial')) ?></span>
        <div class="s-meta"><?= e($p['cat_name'] ?? '') ?> · <?= e(t('project.by', ['s' => $p['studio']])) ?></div>
        <h2><?= e($p['name']) ?></h2>
        <p class="lead"<?= lang_attr($p['tagline_lang']) ?>><?= e($p['tagline']) ?></p>
        <div class="cf"><?= platform_chips($p) ?></div>
        <div class="s-acts">
          <a class="btn p" href="<?= href('/projet/' . $p['slug']) ?>"><?= e(t('project.see')) ?><span class="fl"><?= icon('arrow') ?></span></a>
          <a class="btn k" href="<?= out_url($p, $store) ?>" rel="nofollow noopener" target="_blank"><?= icon($store === 'web' ? 'web' : ($store === 'android' ? 'play' : 'store')) ?><span><?= e(t('out.short.' . $store)) ?></span></a>
        </div>
      </div>
      <div class="s-vis"><?= Pepite\View::partial('partials/visual', ['p' => $p, 'eager' => $i === 0]) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if ($n > 1): ?>
  <div class="ctl">
    <button class="ib" type="button" data-car-act="prev" aria-label="<?= e(t('carousel.prev')) ?>"><span class="fl"><?= icon('chev-l') ?></span></button>
    <button class="ib" type="button" data-car-act="next" aria-label="<?= e(t('carousel.next')) ?>"><span class="fl"><?= icon('chev-r') ?></span></button>
    <div class="dots"><?php for ($i = 0; $i < $n; $i++): ?><button type="button" data-car-act="dot" data-i="<?= $i ?>" aria-label="<?= e(t('carousel.of', ['a' => $i + 1, 'b' => $n])) ?>"><i></i></button><?php endfor; ?></div>
    <span class="sp"></span>
    <span class="rm" hidden><?= e(t('carousel.reduced')) ?></span>
    <button class="ib pz" type="button" data-car-act="pause" aria-label="<?= e(t('carousel.pause')) ?>"><span class="i-pause"><?= icon('pause') ?></span><span class="i-play"><?= icon('play-o') ?></span></button>
  </div>
  <?php endif; ?>
</section>
