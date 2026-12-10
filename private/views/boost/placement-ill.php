<?php
// Petit schéma qui montre où le projet apparaîtra (zone sponsorisée en couleur).
$hl = '#e8a21a';
?>
<svg viewBox="0 0 120 80" role="img" aria-label="<?= e(t('boost.place.' . $placement)) ?>" class="place-ill">
  <rect x="1" y="1" width="118" height="78" rx="8" fill="#fff" stroke="#d6dbe5"/>
  <rect x="8" y="7" width="40" height="5" rx="2.5" fill="#cfd5e0"/>
  <?php if ($placement === 'home'): ?>
    <rect x="8" y="16" width="104" height="22" rx="4" fill="#e6eafb"/>
    <rect x="8" y="42" width="49" height="16" rx="4" fill="<?= $hl ?>"/><rect x="61" y="42" width="49" height="16" rx="4" fill="<?= $hl ?>" opacity=".55"/>
    <rect x="8" y="62" width="23" height="11" rx="3" fill="#eef1f6"/><rect x="35" y="62" width="23" height="11" rx="3" fill="#eef1f6"/><rect x="62" y="62" width="23" height="11" rx="3" fill="#eef1f6"/><rect x="89" y="62" width="23" height="11" rx="3" fill="#eef1f6"/>
  <?php elseif ($placement === 'catalogue'): ?>
    <rect x="8" y="16" width="26" height="57" rx="4" fill="#eef1f6"/>
    <rect x="38" y="16" width="74" height="18" rx="4" fill="<?= $hl ?>"/>
    <rect x="38" y="38" width="35" height="16" rx="4" fill="#eef1f6"/><rect x="77" y="38" width="35" height="16" rx="4" fill="#eef1f6"/>
    <rect x="38" y="57" width="35" height="16" rx="4" fill="#eef1f6"/><rect x="77" y="57" width="35" height="16" rx="4" fill="#eef1f6"/>
  <?php else: ?>
    <rect x="8" y="16" width="20" height="6" rx="3" fill="#405bd5"/><rect x="31" y="16" width="20" height="6" rx="3" fill="#eef1f6"/><rect x="54" y="16" width="20" height="6" rx="3" fill="#eef1f6"/>
    <rect x="8" y="26" width="104" height="18" rx="4" fill="<?= $hl ?>"/>
    <rect x="8" y="48" width="33" height="25" rx="4" fill="#eef1f6"/><rect x="44" y="48" width="33" height="25" rx="4" fill="#eef1f6"/><rect x="80" y="48" width="32" height="25" rx="4" fill="#eef1f6"/>
  <?php endif; ?>
</svg>
