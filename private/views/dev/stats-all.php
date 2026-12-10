<?php use Pepite\I18n; ?>
<div class="sm-head"><div><h1><?= e(t('menu.stats')) ?></h1><p><?= e(t('dev.stats.all_sub')) ?></p></div></div>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('chart') ?><span><?= e(t('dev.stats.none')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('admin.users.col_user')) ?></th><th class="num"><?= e(t('dev.stats.views')) ?></th><th class="num"><?= e(t('dev.stats.favorites')) ?></th><th class="num"><?= e(t('platform.web')) ?></th><th class="num">Google Play</th><th class="num">App Store</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="c-pj" data-l=""><a class="u" href="<?= href('/dev/projets/' . (int) $r['id'] . '/statistiques') ?>"><?= e($r['name']) ?></a><?php if (!$r['live_revision_id']): ?><small><?= e(t('dev.stats.not_live_short')) ?></small><?php endif; ?></td>
        <td class="num" data-l="<?= e(t('dev.stats.views')) ?>"><?= e(I18n::number((int) $r['views'])) ?></td>
        <td class="num" data-l="<?= e(t('dev.stats.favorites')) ?>"><?= e(I18n::number((int) $r['favorites'])) ?></td>
        <td class="num" data-l="<?= e(t('platform.web')) ?>"><?= e(I18n::number((int) $r['web'])) ?></td>
        <td class="num" data-l="Google Play"><?= e(I18n::number((int) $r['android'])) ?></td>
        <td class="num" data-l="App Store"><?= e(I18n::number((int) $r['ios'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
  <p class="pn" style="margin:12px 0 0"><?= e(t('admin.top.note')) ?></p>
</section>
