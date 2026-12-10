<?php
use Pepite\Auth;

$known = [400, 403, 404, 405, 410, 419, 422, 429, 500];
$v = $variant ?? $status;
$code = in_array($v, $known, true) ? $v : 500;
?>
<div class="w err-page">
  <div>
    <?php if ($code !== 419): ?><p class="code"><?= (int) $status ?></p><?php endif; ?>
    <h1><?= e(t('error.' . $code . '.title')) ?></h1>
    <p><?= e(t('error.' . $code . '.text')) ?></p>
    <?php if (!empty($detail)): ?><pre style="text-align:start;white-space:pre-wrap;background:var(--soft);padding:12px;border-radius:12px;font-size:13px"><?= e($detail) ?></pre><?php endif; ?>
    <a class="btn p" href="<?= href(Auth::check() ? Auth::homePath() : '/') ?>"><?= e(Auth::check() ? t('nav.my_space') : t('nav.home')) ?></a>
  </div>
</div>
