<?php if (!empty($flashes)): ?>
<div class="flashes" role="status" aria-live="polite">
  <?php foreach ($flashes as $f): ?>
  <div class="flash <?= e($f['type']) ?>"><?= icon($f['type'] === 'success' ? 'check' : ($f['type'] === 'error' ? 'alert' : 'info')) ?><span><?= e($f['message']) ?></span></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
