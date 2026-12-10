<?php
$d = $r['details'] ? (json_decode($r['details'], true) ?: []) : [];
$vars = [
    'actor' => $r['actor_name'] ?? t('audit.system'),
    'target' => $r['target_name'] ?? ($d['reference'] ?? ($r['target_id'] ? '#' . $r['target_id'] : '')),
    'from' => isset($d['from']) ? role_label($d['from']) : '',
    'to' => isset($d['to']) ? role_label($d['to']) : '',
    'role' => isset($d['role']) ? role_label($d['role']) : '',
    'reason' => $d['reason'] ?? '',
    'key' => $d['key'] ?? '',
    'fields' => isset($d['fields']) ? implode(', ', array_map(static fn($f) => t('settings.' . $f), $d['fields'])) : '',
];
$key = 'audit.' . $r['action'];
$text = t($key, $vars);
echo e($text === $key ? $r['action'] : $text);
if (in_array($r['target_type'], ['project', 'order', 'offer', 'category'], true) && !empty($d['name'])) {
    echo ' · <b>' . e($d['name']) . '</b>';
}
if ($r['target_type'] === 'user' && $r['target_id'] && empty($hideLink)): ?>
 · <a href="<?= href('/admin/utilisateurs/' . (int) $r['target_id']) ?>" style="color:var(--blue-d)"><?= e(t('common.open')) ?></a>
<?php endif;
if ($r['target_type'] === 'order' && !empty($d['reference']) && Pepite\Auth::is('admin')): ?>
 · <a href="<?= href('/admin/boost/commandes/' . $d['reference']) ?>" style="color:var(--blue-d)"><?= e(t('common.open')) ?></a>
<?php endif;
