<div class="sm-head"><div><h1><?= e(t('admin.sel.title')) ?></h1><p><?= e(t('admin.sel.sub')) ?></p></div><a class="btn s sm" href="<?= href('/') ?>" target="_blank"><?= icon('external') ?><span><?= e(t('admin.sel.preview')) ?></span></a></div>
<div class="ugrid">
  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.sel.current')) ?></h2></div>
    <p class="pn"><?= e(t('admin.sel.order_note')) ?></p>
    <?php if (!$picks): ?>
      <div class="empty"><?= icon('star') ?><span><?= e(t('admin.sel.empty')) ?></span></div>
    <?php else: ?>
    <ol class="sel-list">
      <?php foreach ($picks as $i => $pk): $p = $projects[$pk['project_id']] ?? null; ?>
      <li>
        <?php if ($p): ?><?= project_logo($p, 36) ?><span class="sl-n"><b><?= e($p['name']) ?></b><small><?= e($p['studio']) ?></small></span>
        <?php else: ?><span class="sl-n"><b>#<?= (int) $pk['project_id'] ?></b><small><?= e(t('admin.sel.hidden')) ?></small></span><?php endif; ?>
        <span class="sl-a">
          <form method="post" action="<?= href('/admin/selections/' . (int) $pk['id'] . '/monter') ?>"><?= csrf_field() ?><button class="ib" type="submit"<?= $i === 0 ? ' disabled' : '' ?> aria-label="<?= e(t('admin.sel.up')) ?>">↑</button></form>
          <form method="post" action="<?= href('/admin/selections/' . (int) $pk['id'] . '/descendre') ?>"><?= csrf_field() ?><button class="ib" type="submit"<?= $i === count($picks) - 1 ? ' disabled' : '' ?> aria-label="<?= e(t('admin.sel.down')) ?>">↓</button></form>
          <form method="post" action="<?= href('/admin/selections/' . (int) $pk['id'] . '/retirer') ?>"><?= csrf_field() ?><button class="ib" type="submit" aria-label="<?= e(t('admin.sel.remove')) ?>"><?= icon('close') ?></button></form>
        </span>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.sel.add')) ?></h2></div>
    <form class="filters" method="get" action="<?= href('/admin/selections') ?>">
      <div class="field grow"><label for="sq"><?= e(t('admin.sel.search')) ?></label><input class="inp" id="sq" name="q" type="search" value="<?= e($q) ?>"></div>
      <button class="btn k" type="submit" style="min-height:44px"><?= e(t('search.submit')) ?></button>
    </form>
    <?php if ($q !== '' && !$results): ?><div class="empty"><?= icon('search') ?><span><?= e(t('admin.sel.no_result')) ?></span></div><?php endif; ?>
    <ul class="sel-list">
      <?php foreach ($results as $p): ?>
      <li><?= project_logo($p, 36) ?><span class="sl-n"><b><?= e($p['name']) ?></b><small><?= e($p['studio']) ?></small></span>
        <span class="sl-a"><?php if (in_array((int) $p['id'], $picked, true)): ?><span class="badge active"><?= e(t('admin.sel.already')) ?></span><?php else: ?>
          <form method="post" action="<?= href('/admin/selections') ?>"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>"><button class="btn s sm" type="submit"><?= e(t('admin.sel.add_btn')) ?></button></form>
        <?php endif; ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
