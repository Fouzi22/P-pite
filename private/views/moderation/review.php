<?php
use Pepite\Auth;
use Pepite\I18n;
use Pepite\Moderation;
use Pepite\Projects;

$pending = $rev['status'] === 'pending' && (int) $project['current_revision_id'] === (int) $rev['id'];
$isEdit = $live !== null;
$langs = array_keys($rev['texts']);
$label = static function (string $f): string {
    if (preg_match('/^(tagline|description|features)_(fr|ar|en)$/', $f, $m)) {
        return t('dev.field.' . $m[1], ['lang' => t('lang.' . $m[2])]);
    }
    return t('mod.diff.' . $f);
};
$dec = $old['decision'] ?? '';
$links = ['website_url' => 'web', 'android_url' => 'android', 'ios_url' => 'ios'];
?>
<p style="margin:0 0 8px"><a href="<?= href('/moderation') ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('space.mod.queue')) ?></a></p>
<div class="sm-head">
  <div>
    <div class="cid" style="gap:14px"><?= project_logo(['name' => $rev['name'], 'logo_path' => $rev['logo_path'], 'accent_color' => $rev['draft_color'] ?: $project['accent_color']], 56) ?>
      <div><h1 style="margin:0"><?= e($rev['name']) ?></h1>
        <p style="margin:4px 0 0"><span class="st-badge <?= $isEdit ? 'live' : 'pending' ?>"><?= e(t($isEdit ? 'mod.type.edit' : 'mod.type.new')) ?></span>
          <span class="st-badge <?= e($rev['status']) ?>"><?= e(t('dev.status.' . ($rev['status'] === 'superseded' ? 'approved' : $rev['status']))) ?></span>
          <?= e(t('project.by', ['s' => $project['studio']])) ?><?php if ($rev['submitted_at']): ?> · <?= e(t('dev.submitted_on', ['date' => I18n::date($rev['submitted_at'], 'datetime')])) ?><?php endif; ?></p></div></div>
  </div>
  <a class="btn s sm" href="<?= href('/moderation/fiches/' . (int) $rev['id'] . '/apercu') ?>" target="_blank"><?= icon('eye') ?><span><?= e(t('mod.review.preview')) ?></span></a>
</div>

<?php if (!$pending): ?>
<div class="flash info" style="margin-bottom:16px"><?= icon('info') ?><span><?= e(t('mod.review.not_pending')) ?></span></div>
<?php endif; ?>

<div class="rv-layout">
  <div class="rv-main">
    <section class="panel">
      <div class="ph"><h2><?= e(t('mod.review.auto')) ?></h2></div>
      <?php if (!$problems): ?>
        <p class="auto-ok"><?= icon('check') ?><span><?= e(t('mod.review.auto_ok')) ?></span></p>
      <?php else: ?>
        <ul class="auto-ko"><?php foreach ($problems as $f => $er): ?><li><?= icon('alert') ?><span><b><?= e($label($f === 'logo' || $f === 'links' || $f === 'name' || $f === 'category_id' || $f === 'product_langs' ? $f : $f)) ?></b> : <?= e(t($er['key'], $er['vars'] ?? [])) ?></span></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>

    <?php if ($isEdit): ?>
    <section class="panel diff">
      <div class="ph"><h2><?= e(t('mod.review.changes')) ?></h2><a href="<?= href('/projet/' . $project['slug']) ?>" target="_blank"><?= e(t('mod.review.see_live')) ?></a></div>
      <?php if (!$diff): ?>
        <p class="pn"><?= e(t('mod.review.no_change')) ?></p>
      <?php else: ?>
      <p class="pn"><?= e(tp('mod.n.changes', count($diff))) ?></p>
      <?php foreach ($diff as $d): ?>
      <div class="dline">
        <b><?= e($label($d['field'])) ?></b>
        <?php if (!empty($d['image'])): ?>
          <div class="dimg"><?php if ($d['before']): ?><figure><img src="<?= upload_url($d['before']) ?>" alt=""><figcaption><?= e(t('mod.diff.before')) ?></figcaption></figure><?php endif; ?><span class="fl" aria-hidden="true">→</span><?php if ($d['after']): ?><figure><img src="<?= upload_url($d['after']) ?>" alt=""><figcaption><?= e(t('mod.diff.after')) ?></figcaption></figure><?php else: ?><em><?= e(t('mod.diff.removed')) ?></em><?php endif; ?></div>
        <?php elseif ($d['field'] === 'shots'): ?>
          <p><?= e(t('mod.diff.shots_summary', ['a' => count($d['added']), 'r' => count($d['removed'])])) ?><?= $d['reordered'] ? ' ' . e(t('mod.diff.reordered')) : '' ?></p>
          <div class="dimg"><?php foreach ($d['added'] as $pth): ?><figure class="add"><img src="<?= upload_url($pth) ?>" alt=""><figcaption><?= e(t('mod.diff.added')) ?></figcaption></figure><?php endforeach; ?><?php foreach ($d['removed'] as $pth): ?><figure class="rem"><img src="<?= upload_url($pth) ?>" alt=""><figcaption><?= e(t('mod.diff.removed')) ?></figcaption></figure><?php endforeach; ?></div>
        <?php else:
            $l = preg_match('/_(fr|ar|en)$/', $d['field'], $mm) ? $mm[1] : ''; ?>
          <div class="dtxt"><div class="b"<?= $l ? lang_attr($l) : '' ?>><?= $d['before'] !== '' ? nl2br(e($d['before'])) : '<em>' . e(t('mod.diff.empty')) . '</em>' ?></div><div class="a"<?= $l ? lang_attr($l) : '' ?>><?= $d['after'] !== '' ? nl2br(e($d['after'])) : '<em>' . e(t('mod.diff.empty')) . '</em>' ?></div></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($reports): ?>
    <section class="panel" style="border-color:#f0d7a8">
      <div class="ph"><h2><?= e(tp('mod.n.reports', count($reports))) ?></h2><a href="<?= href('/moderation/signalements') ?>"><?= e(t('menu.reports')) ?></a></div>
      <ul class="feed"><?php foreach ($reports as $r): ?><li><time><?= e(I18n::date($r['created_at'], 'datetime')) ?></time><span><b><?= e(t('report.reason.' . $r['reason'])) ?></b><?= $r['message'] ? ' : <bdi dir="auto">' . e($r['message']) . '</bdi>' : '' ?></span></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <section class="panel">
      <div class="ph"><h2><?= e(t('dev.sec.visuals')) ?></h2></div>
      <div class="rv-vis">
        <figure><?php if ($rev['logo_path']): ?><a href="<?= upload_url($rev['logo_path']) ?>" target="_blank"><img class="upl-logo" src="<?= upload_url($rev['logo_path']) ?>" alt="<?= e(t('dev.field.logo')) ?>"></a><?php else: ?><span class="upl-logo empty"><?= icon('alert') ?></span><?php endif; ?><figcaption><?= e(t('dev.field.logo')) ?></figcaption></figure>
        <?php if ($rev['cover_path']): ?><figure><a href="<?= upload_url($rev['cover_path']) ?>" target="_blank"><img class="rv-cover" src="<?= upload_url($rev['cover_path']) ?>" alt="<?= e(t('dev.field.cover')) ?>"></a><figcaption><?= e(t('dev.img.cover')) ?></figcaption></figure><?php endif; ?>
      </div>
      <?php if ($rev['images']): ?>
      <div class="rv-shots"><?php foreach ($rev['images'] as $i => $im): ?><a href="<?= upload_url($im['path']) ?>" target="_blank"><img src="<?= upload_url($im['path']) ?>" alt="<?= e(t('project.shot_alt', ['n' => $i + 1, 'name' => $rev['name']])) ?>" loading="lazy"><span><?= (int) $im['width'] ?> × <?= (int) $im['height'] ?></span></a><?php endforeach; ?></div>
      <?php else: ?><p class="pn"><?= e(t('mod.review.no_shots')) ?></p><?php endif; ?>
    </section>

    <section class="panel">
      <div class="ph"><h2><?= e(t('dev.sec.texts')) ?></h2></div>
      <?php foreach ($langs as $l): $t = $rev['texts'][$l]; ?>
      <div class="rv-lang">
        <h3><?= e(t('lang.' . $l)) ?><?= $l === $rev['original_lang'] ? ' · ' . e(t('dev.texts.original')) : '' ?></h3>
        <div<?= lang_attr($l) ?>>
          <p class="rv-tag"><?= e($t['tagline']) ?></p>
          <?php foreach (preg_split('/\R{2,}/', trim($t['description'])) ?: [] as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
          <?php if (trim((string) $t['features']) !== ''): ?><ul><?php foreach (array_filter(preg_split('/\R/', $t['features']) ?: []) as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </section>

    <section class="panel">
      <div class="ph"><h2><?= e(t('dev.sec.links')) ?></h2></div>
      <ul class="rv-links">
        <?php foreach ($links as $col => $kind): if (empty($rev[$col])) { continue; } $valid = Projects::validLink($kind, $rev[$col]); ?>
        <li><?= icon($kind) ?><span class="rl-t"><b><?= e(t('dev.field.' . $col)) ?></b><?= ltr($rev[$col], 'ref wrap') ?></span>
          <span class="st-badge <?= $valid ? 'approved' : 'rejected' ?>"><?= e(t($valid ? 'mod.link.format_ok' : 'mod.link.format_ko')) ?></span>
          <a class="btn s sm" href="<?= e($rev[$col]) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= icon('external') ?><span><?= e(t('mod.link.open')) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
      <p class="pn" style="margin:10px 0 0"><?= e(t('mod.link.note')) ?></p>
    </section>

    <section class="panel">
      <div class="ph"><h2><?= e(t('project.info')) ?></h2></div>
      <dl class="kv" style="background:none;padding:0">
        <dt><?= e(t('dev.field.category_id')) ?></dt><dd><?= e($category ?? '—') ?></dd>
        <dt><?= e(t('dev.field.sector')) ?></dt><dd><?= e($rev['sector'] ?: '—') ?></dd>
        <dt><?= e(t('dev.field.keywords')) ?></dt><dd><?= e($rev['keywords'] ?: '—') ?></dd>
        <dt><?= e(t('dev.field.price')) ?></dt><dd><?= e(t($rev['is_free'] ? 'price.free' : 'price.paid')) ?></dd>
        <dt><?= e(t('dev.field.product_langs')) ?></dt><dd><?= e(implode(', ', array_map('product_lang_label', array_filter(explode(',', (string) $rev['product_langs'])))) ?: '—') ?></dd>
        <dt><?= e(t('mod.review.owner')) ?></dt><dd><?= e($project['studio']) ?> · <?= ltr($project['owner_email']) ?> · <?= e(t('studio.since', ['date' => I18n::date($project['owner_since'])])) ?></dd>
      </dl>
    </section>

    <?php if ($history): ?>
    <section class="panel">
      <div class="ph"><h2><?= e(t('mod.review.history')) ?></h2></div>
      <ul class="feed"><?php foreach ($history as $h): $dd = json_decode((string) $h['details'], true) ?: []; ?>
        <li><time><?= e(I18n::date($h['created_at'], 'datetime')) ?></time><span><b><?= e(t('mod.hist.' . $h['action'])) ?></b> · <?= e($h['actor'] ?? t('audit.system')) ?><?= !empty($dd['note']) ? ' · « <bdi dir="auto">' . e($dd['note']) . '</bdi> »' : '' ?></span></li>
      <?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <?php if (Auth::is('admin') && $project['live_revision_id']): ?>
    <section class="panel danger">
      <?php if ((int) $project['is_suspended'] === 1): ?>
      <div class="ph"><h2><?= e(t('admin.project.restore_title')) ?></h2></div>
      <form method="post" action="<?= href('/admin/projets/' . (int) $project['id'] . '/restaurer') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="/moderation/fiches/<?= (int) $rev['id'] ?>"><button class="btn p sm" type="submit"><?= e(t('admin.project.restore')) ?></button></form>
      <?php else: ?>
      <div class="ph"><h2><?= e(t('admin.project.suspend_title')) ?></h2></div>
      <p class="pn"><?= e(t('admin.project.suspend_note')) ?></p>
      <form class="form" method="post" action="<?= href('/admin/projets/' . (int) $project['id'] . '/suspendre') ?>" data-confirm="<?= e(t('admin.project.suspend_confirm')) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="/moderation/fiches/<?= (int) $rev['id'] ?>">
        <div class="field"><label for="sreason"><?= e(t('admin.user.reason')) ?></label><input class="inp" id="sreason" name="reason" maxlength="255" required></div>
        <div class="acts"><button class="btn s sm" type="submit" style="color:var(--bad);border-color:#f0c4bf"><?= e(t('admin.project.suspend')) ?></button></div></form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

  <aside class="rv-side">
    <?php if ($pending): ?>
    <form class="panel dec" method="post" action="<?= href('/moderation/fiches/' . (int) $rev['id'] . '/decision') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="ph"><h2><?= e(t('mod.dec.title')) ?></h2></div>
      <fieldset class="field">
        <legend class="lbl"><?= e(t('mod.dec.checklist')) ?></legend>
        <?php foreach (['visuals', 'texts', 'links', 'content'] as $c): ?><label class="opt-r"><input type="checkbox"><span><?= e(t('mod.check.' . $c)) ?></span></label><?php endforeach; ?>
        <p class="hint"><?= e(t('mod.dec.checklist_hint')) ?></p>
      </fieldset>
      <fieldset class="field dec-choice">
        <legend class="lbl"><?= e(t('mod.dec.choice')) ?></legend>
        <?php foreach (Moderation::DECISIONS as $d): ?>
        <label class="dc <?= $d ?>"><input type="radio" name="decision" value="<?= $d ?>"<?= $dec === $d ? ' checked' : '' ?> required><span><b><?= e(t('mod.dec.' . $d)) ?></b><small><?= e(t('mod.dec.' . $d . '_hint')) ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="field dec-reason"><label for="reason"><?= e(t('mod.dec.reason')) ?></label>
        <select class="inp" id="reason" name="reason"><option value=""><?= e(t('dev.choose')) ?></option>
          <?php foreach (Moderation::REJECT_REASONS as $r): ?><option value="<?= $r ?>"<?= ($old['reason'] ?? '') === $r ? ' selected' : '' ?>><?= e(t('mod.reason.' . $r)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="note"><?= e(t('mod.dec.note')) ?></label>
        <textarea class="inp" dir="auto" id="note" name="note" rows="5" maxlength="2000"<?= field_attrs($errors, 'note') ?>><?= e($old['note'] ?? '') ?></textarea>
        <p class="hint"><?= e(t('mod.dec.note_hint')) ?></p><?= field_error($errors, 'note') ?></div>
      <button class="btn p" type="submit" style="width:100%"><?= e(t('mod.dec.submit')) ?></button>
      <p class="pn" style="margin:10px 0 0"><?= e(t('mod.dec.notify')) ?></p>
    </form>
    <?php endif; ?>
    <?php if ($nextId && $nextId !== (int) $rev['id']): ?>
    <a class="btn s" style="width:100%;margin-top:12px" href="<?= href('/moderation/fiches/' . $nextId) ?>"><?= e(t('mod.review.skip')) ?><span class="fl"><?= icon('arrow') ?></span></a>
    <?php endif; ?>
  </aside>
</div>
