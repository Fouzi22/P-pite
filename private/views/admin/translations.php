<?php
use Pepite\I18n;

$qs = static fn(array $extra = []) => array_filter($extra + $filters + ['page' => null], static fn($v) => $v !== '' && $v !== null);
$ret = http_build_query($qs(['page' => $page > 1 ? $page : null]));
?>
<div class="sm-head"><div><h1><?= e(t('menu.translations')) ?></h1><p><?= e(t('admin.tr.sub')) ?></p></div></div>
<div class="kpis" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="kpi"><span><?= e(t('admin.tr.k_total')) ?></span><b><?= e(I18n::number($stats['total'])) ?></b><small><?= e(t('admin.tr.k_total_s')) ?></small></div>
  <a class="kpi<?= $stats['missing'] ? ' hot' : '' ?>" href="<?= href('/admin/traductions', ['filtre' => 'manquants']) ?>"><span><?= e(t('admin.tr.k_missing')) ?></span><b><?= e(I18n::number($stats['missing'])) ?></b><small><?= e(t($stats['missing'] ? 'admin.tr.k_missing_s' : 'admin.tr.k_missing_none')) ?></small></a>
  <a class="kpi" href="<?= href('/admin/traductions', ['filtre' => 'modifies']) ?>"><span><?= e(t('admin.tr.k_edited')) ?></span><b><?= e(I18n::number($stats['edited'])) ?></b><small><?= e(t('admin.tr.k_edited_s')) ?></small></a>
</div>
<form class="filters" method="get" action="<?= href('/admin/traductions') ?>">
  <div class="field grow"><label for="tq"><?= e(t('admin.tr.search')) ?></label><input class="inp" id="tq" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('admin.tr.search_ph')) ?>"></div>
  <div class="field"><label for="ts"><?= e(t('admin.tr.section')) ?></label>
    <select class="inp" id="ts" name="section"><option value=""><?= e(t('common.all')) ?></option>
      <?php foreach ($sections as $s => $n): ?><option value="<?= e($s) ?>"<?= $filters['section'] === $s ? ' selected' : '' ?>><?= e($s) ?> (<?= (int) $n ?>)</option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="tf"><?= e(t('admin.tr.show')) ?></label>
    <select class="inp" id="tf" name="filtre"><option value=""><?= e(t('admin.tr.show_all')) ?></option>
      <option value="manquants"<?= $filters['filtre'] === 'manquants' ? ' selected' : '' ?>><?= e(t('admin.tr.show_missing')) ?></option>
      <option value="modifies"<?= $filters['filtre'] === 'modifies' ? ' selected' : '' ?>><?= e(t('admin.tr.show_edited')) ?></option>
    </select></div>
  <button class="btn k" type="submit" style="min-height:44px"><?= e(t('common.filter')) ?></button>
</form>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('lang') ?><span><?= e(t('admin.tr.none')) ?></span></div>
<?php else: ?>
  <p class="pn" style="margin:0 0 10px"><?= e(tp('admin.tr.n', $total)) ?></p>
  <ul class="tr-list">
  <?php foreach ($rows as $r): ?>
    <li>
      <div class="tr-h"><code class="ref"><?= e($r['key']) ?></code>
        <?php foreach ($r['missing'] as $l): ?><span class="st-badge rejected"><?= e(t('admin.tr.missing_in', ['lang' => strtoupper($l)])) ?></span><?php endforeach; ?>
        <?php if ($r['edited']): ?><span class="st-badge pending"><?= e(t('admin.tr.edited_in', ['langs' => strtoupper(implode(', ', $r['edited']))])) ?></span><?php endif; ?>
        <?php if ($r['plural']): ?><span class="st-badge draft"><?= e(t('admin.tr.plural')) ?></span><?php else: ?>
        <a class="btn s sm" href="<?= href('/admin/traductions/modifier', ['cle' => $r['key'], 'retour' => $ret]) ?>"><?= e(t('common.edit')) ?></a><?php endif; ?></div>
      <dl class="tr-v">
        <dt>FR</dt><dd lang="fr"><?= e(mb_strimwidth($r['fr'], 0, 220, '…')) ?></dd>
        <dt>AR</dt><dd lang="ar" dir="rtl"><?= e(mb_strimwidth($r['ar'], 0, 220, '…')) ?></dd>
        <dt>EN</dt><dd lang="en"><?= e(mb_strimwidth($r['en'], 0, 220, '…')) ?></dd>
      </dl>
    </li>
  <?php endforeach; ?>
  </ul>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn s sm" href="<?= href('/admin/traductions', $qs(['page' => $page - 1 > 1 ? $page - 1 : null])) ?>"><span class="fl">←</span> <?= e(t('common.prev')) ?></a><?php else: ?><span></span><?php endif; ?>
    <span><?= e(t('common.page_of', ['a' => $page, 'b' => $pages])) ?></span>
    <?php if ($page < $pages): ?><a class="btn s sm" href="<?= href('/admin/traductions', $qs(['page' => $page + 1])) ?>"><?= e(t('common.next')) ?> <span class="fl">→</span></a><?php else: ?><span></span><?php endif; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</section>
