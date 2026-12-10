<?php use Pepite\I18n; ?>
<div class="sm-head"><div><h1><?= e(t('admin.log')) ?></h1><p><?= e(t('admin.log.sub')) ?></p></div></div>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('inbox') ?><span><?= e(t('admin.recent_empty')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('admin.log.col_date')) ?></th><th><?= e(t('admin.log.col_event')) ?></th><th><?= e(t('admin.log.col_ip')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-l="<?= e(t('admin.log.col_date')) ?>"><span class="nw"><?= e(I18n::date($r['created_at'], 'datetime')) ?></span></td>
        <td class="c-pj" data-l="<?= e(t('admin.log.col_event')) ?>"><?= Pepite\View::partial('admin/audit-line', ['r' => $r]) ?></td>
        <td data-l="<?= e(t('admin.log.col_ip')) ?>"><?= ltr((string) $r['ip'], 'ref') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn s sm" href="<?= href('/admin/journal', ['page' => $page - 1]) ?>"><span class="fl">←</span> <?= e(t('common.prev')) ?></a><?php else: ?><span></span><?php endif; ?>
    <span><?= e(t('common.page_of', ['a' => $page, 'b' => $pages])) ?></span>
    <?php if ($page < $pages): ?><a class="btn s sm" href="<?= href('/admin/journal', ['page' => $page + 1]) ?>"><?= e(t('common.next')) ?> <span class="fl">→</span></a><?php else: ?><span></span><?php endif; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</section>
