<?php
use Pepite\Catalog;
use Pepite\I18n;

$tagline = Catalog::textFor($p, 'tagline');
$desc = Catalog::textFor($p, 'description');
$feat = Catalog::textFor($p, 'features');
$features = array_values(array_filter(array_map('trim', preg_split('/\R/', $feat['text']) ?: [])));
$listingLangs = array_keys($p['texts']);
$stores = array_values(array_intersect(['android', 'ios'], $p['platforms']));
$outLabel = ['web' => 'out.web', 'android' => 'out.android', 'ios' => 'out.ios'];
$outIcon = ['web' => 'web', 'android' => 'play', 'ios' => 'store'];
$reportOpen = !empty($old['_report']);
$preview = !empty($preview);
// Aperçu : liens directs (non comptés) ; fiche publique : sortie comptée.
$outHref = static fn(string $pl) => $preview ? e((string) $p[Catalog::URL_COL[$pl]]) : out_url($p, $pl);
?>
<?php if ($preview): ?>
<div class="preview-bar"><div class="w"><?= icon('eye') ?><span><?= e(t('dev.preview.banner')) ?></span><a class="btn s sm" href="<?= href($previewBack ?? '/dev/projets/' . (int) $p['id'] . '/modifier') ?>"><?= e(t(isset($previewBack) ? 'mod.preview.back' : 'dev.preview.back')) ?></a></div></div>
<?php endif; ?>
<div style="--c:<?= e($p['accent_color']) ?>">
<section class="fh">
  <div class="w" style="display:block;padding-bottom:0">
    <nav class="crumbs" aria-label="<?= e(t('project.breadcrumb')) ?>">
      <a href="<?= href('/') ?>"><?= e(t('nav.home')) ?></a><span class="fl" aria-hidden="true">›</span>
      <?php if (!empty($p['cat_slug'])): ?><a href="<?= href('/catalogue', ['cat' => $p['cat_slug']]) ?>"><?= e($p['cat_name']) ?></a><span class="fl" aria-hidden="true">›</span><?php endif; ?>
      <span aria-current="page"><?= e($p['name']) ?></span>
    </nav>
  </div>
  <div class="w">
    <div>
      <div class="fid"><?= project_logo($p, 84) ?><div><h1><?= e($p['name']) ?></h1>
        <?php if (!empty($p['studio_slug'])): ?><a href="<?= href('/studio/' . $p['studio_slug']) ?>"><?= e($p['studio']) ?></a><?php else: ?><span><?= e($p['studio']) ?></span><?php endif; ?>
      </div></div>
      <p class="lead"<?= lang_attr($tagline['lang']) ?>><?= e($tagline['text']) ?></p>
      <div class="chips"><?php if (!empty($p['cat_name'])): ?><span class="pl"><?= e($p['cat_name']) ?></span><?php endif; ?><?= platform_chips($p) ?></div>
      <div class="outs" data-outs>
        <?php foreach ($p['platforms'] as $pl): ?>
        <a class="btn <?= $pl === 'web' ? 's' : 'k' ?>" href="<?= $outHref($pl) ?>" target="_blank" rel="nofollow noopener"><?= icon($outIcon[$pl]) ?><span><?= e(t($outLabel[$pl])) ?></span></a>
        <?php endforeach; ?>
      </div>
      <?php if ($stores): ?><p class="store-note"><?= e(t('project.store_note')) ?></p><?php endif; ?>
      <?php if (!$preview): ?>
      <div class="sec-acts">
        <?= Pepite\View::partial('partials/fav-button', ['p' => $p, 'on' => $isFav]) ?>
        <details class="rep"<?= $reportOpen ? ' open' : '' ?>>
          <summary class="btn t"><?= icon('flag') ?><span><?= e(t('project.report')) ?></span></summary>
          <form class="rep-panel form" method="post" action="<?= href('/projet/' . $p['slug'] . '/signaler') ?>">
            <?= csrf_field() ?>
            <b><?= e(t('project.report.title')) ?></b>
            <fieldset class="fgroup">
              <legend class="sr"><?= e(t('project.report.reason')) ?></legend>
              <?php foreach (['broken_link', 'misleading', 'inappropriate', 'other'] as $i => $r): ?>
              <label class="opt"><input type="radio" name="reason" value="<?= $r ?>"<?= ($old['reason'] ?? 'broken_link') === $r ? ' checked' : '' ?>><?= e(t('report.reason.' . $r)) ?></label>
              <?php endforeach; ?>
            </fieldset>
            <div class="field">
              <label for="rmsg"><?= e(t('project.report.message')) ?></label>
              <textarea class="inp" id="rmsg" name="message" rows="3" maxlength="1000"<?= field_attrs($errors, 'message') ?>><?= e($old['message'] ?? '') ?></textarea>
              <?= field_error($errors, 'message') ?>
            </div>
            <div class="acts"><button class="btn p" type="submit"><?= e(t('project.report.send')) ?></button><button class="btn t" type="button" data-close-details><?= e(t('common.cancel')) ?></button></div>
          </form>
        </details>
      </div>
      <?php endif; ?>
    </div>
    <div class="fvis"><?= Pepite\View::partial('partials/visual', ['p' => $p, 'eager' => true]) ?></div>
  </div>
</section>

<div class="w">
  <?php if ($p['images']): ?>
  <section class="sec" style="padding-top:28px" aria-labelledby="shots-t">
    <div class="sh"><h2 id="shots-t"><?= e(t('project.shots')) ?></h2>
      <?php if (count($p['images']) > 1): ?><div style="display:flex;gap:8px"><button class="ib" type="button" data-gal="-1" aria-label="<?= e(t('carousel.prev')) ?>"><span class="fl"><?= icon('chev-l') ?></span></button><button class="ib" type="button" data-gal="1" aria-label="<?= e(t('carousel.next')) ?>"><span class="fl"><?= icon('chev-r') ?></span></button></div><?php endif; ?>
    </div>
    <div class="gal" id="gal" tabindex="0" aria-label="<?= e(t('project.shots')) ?>">
      <?php foreach ($p['images'] as $i => $im): $alt = t('project.shot_alt', ['n' => $i + 1, 'name' => $p['name']]); ?>
        <?php if ((int) $im['height'] > (int) $im['width']): ?>
        <div class="phone"><img src="<?= upload_url($im['path']) ?>" alt="<?= e($alt) ?>" width="<?= (int) $im['width'] ?>" height="<?= (int) $im['height'] ?>" loading="lazy" decoding="async"></div>
        <?php else: ?>
        <div class="brw"><div class="bar"><i></i><i></i><i></i></div><img src="<?= upload_url($im['path']) ?>" alt="<?= e($alt) ?>" width="<?= (int) $im['width'] ?>" height="<?= (int) $im['height'] ?>" loading="lazy" decoding="async"></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <div class="fbody">
    <div class="desc">
      <h2><?= e(t('project.about', ['name' => $p['name']])) ?></h2>
      <div class="flang"><?= e(t('project.listing_langs')) ?>
        <?php foreach ($listingLangs as $k => $l): ?><b><?= e(t('lang.' . $l)) ?></b><?= $l === $p['original_lang'] ? ' (' . e(t('project.original')) . ')' : '' ?><?= $k < count($listingLangs) - 1 ? ' ·' : '' ?><?php endforeach; ?>
      </div>
      <?php if ($desc['fallback']): ?>
      <div class="notice" role="note"><?= icon('info') ?><span><?= e(t('project.missing_translation', ['lang' => t('lang.in.' . $desc['lang'])])) ?></span></div>
      <?php endif; ?>
      <div<?= lang_attr($desc['lang']) ?>>
        <?php foreach (preg_split('/\R{2,}/', trim($desc['text'])) ?: [] as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
      </div>
      <?php if ($features): ?>
      <h2 style="margin-top:26px"><?= e(t('project.features')) ?></h2>
      <ul class="feat"<?= lang_attr($feat['lang']) ?>>
        <?php foreach ($features as $x): ?><li><i><?= icon('check') ?></i><span><?= e($x) ?></span></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <aside class="info">
      <h2><?= e(t('project.info')) ?></h2>
      <dl>
        <dt><?= e(t('project.publisher')) ?></dt><dd><?php if (!empty($p['studio_slug'])): ?><a href="<?= href('/studio/' . $p['studio_slug']) ?>" style="color:var(--blue-d)"><?= e($p['studio']) ?></a><?php else: ?><?= e($p['studio']) ?><?php endif; ?></dd>
        <?php if (!empty($p['cat_name'])): ?><dt><?= e(t('project.category')) ?></dt><dd><?= e($p['cat_name']) ?></dd><?php endif; ?>
        <?php if (!empty($p['sector'])): ?><dt><?= e(t('project.sector')) ?></dt><dd<?= lang_attr($p['original_lang']) ?>><?= e($p['sector']) ?></dd><?php endif; ?>
        <dt><?= e(t('project.platforms')) ?></dt><dd><?= e(implode(I18n::lang() === 'ar' ? '، ' : ', ', array_map('platform_label', $p['platforms']))) ?></dd>
        <dt><?= e(t('project.price')) ?></dt><dd><?= e(t($p['is_free'] ? 'price.free' : 'price.paid')) ?></dd>
        <?php if ($p['product_langs_list']): ?><dt><?= e(t('project.product_langs')) ?></dt><dd><?= e(implode(I18n::lang() === 'ar' ? '، ' : ', ', array_map('product_lang_label', $p['product_langs_list']))) ?></dd><?php endif; ?>
        <dt><?= e(t('project.updated')) ?></dt><dd><?= e(I18n::date($p['live_at'])) ?></dd>
        <?php if (!empty($p['keywords'])): ?><dt><?= e(t('project.keywords')) ?></dt><dd><div class="kw"<?= lang_attr($p['original_lang']) ?>><?php foreach (array_filter(array_map('trim', explode(',', $p['keywords']))) as $k): ?><a href="<?= href('/catalogue', ['q' => $k]) ?>"><?= e($k) ?></a><?php endforeach; ?></div></dd><?php endif; ?>
      </dl>
    </aside>
  </div>

  <?php if ($similar): ?>
  <section class="sec" aria-labelledby="sim-t">
    <div class="sh"><h2 id="sim-t"><?= e(t('project.similar')) ?></h2><?php if (!empty($p['studio_slug'])): ?><a href="<?= href('/studio/' . $p['studio_slug']) ?>"><?= e(t('project.more_from', ['s' => $p['studio']])) ?></a><?php endif; ?></div>
    <div class="grid g3"><?php foreach ($similar as $s): ?><?= Pepite\View::partial('partials/card', ['p' => $s, 'favIds' => $favIds]) ?><?php endforeach; ?></div>
  </section>
  <?php endif; ?>
</div>

<?php if ($p['platforms']): ?>
<div class="cta" data-cta>
  <?php foreach ($stores ?: ['web'] as $pl): ?>
  <a class="btn <?= $pl === 'web' ? 'p' : 'k' ?>" href="<?= $outHref($pl) ?>" target="_blank" rel="nofollow noopener" aria-label="<?= e(t($outLabel[$pl])) ?>"><?= icon($outIcon[$pl]) ?><span><?= e(t('out.short.' . $pl)) ?></span></a>
  <?php endforeach; ?>
  <?php if ($stores && in_array('web', $p['platforms'], true)): ?>
  <a class="btn s ico" href="<?= $outHref('web') ?>" target="_blank" rel="nofollow noopener" aria-label="<?= e(t('out.web')) ?>"><?= icon('web') ?></a>
  <?php endif; ?>
</div>
<?php endif; ?>
</div>
