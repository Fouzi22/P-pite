<?php use Pepite\I18n; ?>
<section class="st-head">
  <div class="w">
    <span class="st-av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($s['display_name'], 0, 1))) ?></span>
    <div>
      <p class="st-k"><?= e(t('studio.kicker')) ?></p>
      <h1><?= e($s['display_name']) ?></h1>
      <?php if (!empty($s['bio'])): ?><p class="st-bio"<?= lang_attr($s['bio_lang']) ?>><?= e($s['bio']) ?></p><?php endif; ?>
      <p class="st-meta"><?= e(tp('n.projects', count($items))) ?> · <?= e(t('studio.since', ['date' => I18n::date($s['created_at'])])) ?>
        <?php if (!empty($s['website_url']) && str_starts_with($s['website_url'], 'https://')): ?> · <a href="<?= e($s['website_url']) ?>" rel="nofollow noopener" target="_blank"><?= ltr((string) parse_url($s['website_url'], PHP_URL_HOST)) ?></a><?php endif; ?>
      </p>
    </div>
  </div>
</section>
<div class="w page-w">
  <?php if ($items): ?>
  <div class="grid g3" style="margin-top:28px">
    <?php foreach ($items as $p): ?><?= Pepite\View::partial('partials/card', ['p' => $p, 'favIds' => $favIds]) ?><?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="big-empty" style="margin-top:28px"><span class="ill"><?= icon('folder') ?></span><h2><?= e(t('studio.empty')) ?></h2></div>
  <?php endif; ?>
</div>
