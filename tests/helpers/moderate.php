<?php
// Outil de test : applique une décision de modération (avant l'interface du lot 4).
// Usage : php tests/helpers/moderate.php <dossier private> approve|changes|reject <slug> [message]
declare(strict_types=1);
const PEPITE_CLI = true;
[$_, $private, $action, $slug] = $argv;
$note = $argv[4] ?? '';
require $private . '/bootstrap.php';
$p = Pepite\Db::one('SELECT * FROM projects WHERE slug = ?', [$slug]) ?? exit("projet introuvable\n");
$rev = (int) $p['current_revision_id'];
match ($action) {
    'approve' => Pepite\Projects::approve((int) $p['id'], $rev, null, $note ?: null),
    'changes' => Pepite\Projects::requestChanges($rev, null, $note),
    'reject' => Pepite\Projects::reject($rev, null, $note),
};
echo Pepite\Db::value('SELECT status FROM project_revisions WHERE id = ?', [$rev]), "\n";
