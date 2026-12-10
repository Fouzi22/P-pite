<?php
use Pepite\I18n;

$cur = I18n::lang();
?>
<details class="dd">
  <summary class="mi lb" aria-label="<?= e(t('nav.language')) ?> : <?= e(I18n::LANGS[$cur]['name']) ?>"><?= icon('web') ?><span class="full"><?= e(I18n::LANGS[$cur]['name']) ?></span><span class="short"><?= e(I18n::LANGS[$cur]['short']) ?></span><?= icon('chev', 'chev') ?></summary>
  <div class="menu">
    <?php foreach (I18n::LANGS as $code => $l): ?>
    <a href="<?= e(I18n::switchUrl($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"<?= $code === $cur ? ' aria-current="true"' : '' ?>><span><?= e($l['name']) ?></span><?= $code === $cur ? icon('check') : '' ?></a>
    <?php endforeach; ?>
  </div>
</details>
