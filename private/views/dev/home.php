<div class="sm-head"><div><h1><?= e(t('space.dev.hello', ['name' => Pepite\Auth::user()['display_name']])) ?></h1><p><?= e(t('space.dev.sub')) ?></p></div></div>
<div class="big-empty">
  <span class="ill"><?= icon('folder') ?></span>
  <h2><?= e(t('space.dev.empty_title')) ?></h2>
  <p><?= e(t('space.dev.empty_text')) ?></p>
  <span class="badge"><?= e(t('space.dev.coming')) ?></span>
</div>
<div class="steps">
  <div class="step"><b>1</b><h3><?= e(t('space.dev.s1')) ?></h3><p><?= e(t('space.dev.s1t')) ?></p></div>
  <div class="step"><b>2</b><h3><?= e(t('space.dev.s2')) ?></h3><p><?= e(t('space.dev.s2t')) ?></p></div>
  <div class="step"><b>3</b><h3><?= e(t('space.dev.s3')) ?></h3><p><?= e(t('space.dev.s3t')) ?></p></div>
</div>
