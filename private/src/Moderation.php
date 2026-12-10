<?php
declare(strict_types=1);

namespace Pepite;

/** Modération : file d'attente, examen, décisions (journalisées et notifiées), signalements. */
final class Moderation
{
    public const DECISIONS = ['approve', 'changes', 'reject'];
    public const REJECT_REASONS = ['links', 'visuals', 'description', 'content', 'duplicate', 'other'];

    /** Fiches en attente, la plus ancienne en premier. */
    public static function queue(): array
    {
        return Db::all(
            "SELECT r.id AS rev_id, r.name, r.logo_path, r.submitted_at, p.id AS project_id, p.slug, p.accent_color,
                    p.live_revision_id IS NOT NULL AS is_edit, u.display_name AS studio,
                    (SELECT COUNT(*) FROM reports rp WHERE rp.project_id = p.id AND rp.status = 'open') AS open_reports
             FROM project_revisions r
             JOIN projects p ON p.id = r.project_id AND p.current_revision_id = r.id
             JOIN users u ON u.id = p.owner_id
             WHERE r.status = 'pending'
             ORDER BY r.submitted_at ASC, r.id ASC"
        );
    }

    public static function nextRevisionId(): ?int
    {
        $id = Db::value(
            "SELECT r.id FROM project_revisions r JOIN projects p ON p.id = r.project_id AND p.current_revision_id = r.id
             WHERE r.status = 'pending' ORDER BY r.submitted_at ASC, r.id ASC LIMIT 1"
        );
        return $id === null ? null : (int) $id;
    }

    /** Ce qui change entre la version examinée et la version en ligne (vide pour une nouvelle fiche). */
    public static function diff(array $rev, ?array $live, array $project): array
    {
        if ($live === null) {
            return [];
        }
        $out = [];
        $cmp = static function (string $field, $before, $after) use (&$out): void {
            if ((string) $before !== (string) $after) {
                $out[] = ['field' => $field, 'before' => (string) $before, 'after' => (string) $after];
            }
        };
        foreach (['name', 'sector', 'keywords', 'website_url', 'android_url', 'ios_url', 'original_lang', 'product_langs'] as $f) {
            $cmp($f, $live[$f] ?? '', $rev[$f] ?? '');
        }
        $catName = static fn($id) => $id ? (string) Db::value('SELECT name_' . I18n::lang() . ' FROM categories WHERE id = ?', [$id]) : '';
        $cmp('category_id', $catName($live['category_id']), $catName($rev['category_id']));
        $cmp('is_free', t($live['is_free'] ? 'price.free' : 'price.paid'), t($rev['is_free'] ? 'price.free' : 'price.paid'));
        $cmp('color', $project['accent_color'], $rev['draft_color'] ?: $project['accent_color']);
        foreach (['fr', 'ar', 'en'] as $l) {
            foreach (['tagline', 'description', 'features'] as $f) {
                $cmp($f . '_' . $l, $live['texts'][$l][$f] ?? '', $rev['texts'][$l][$f] ?? '');
            }
        }
        if ((string) $live['logo_path'] !== (string) $rev['logo_path']) {
            $out[] = ['field' => 'logo', 'before' => (string) $live['logo_path'], 'after' => (string) $rev['logo_path'], 'image' => true];
        }
        if ((string) $live['cover_path'] !== (string) $rev['cover_path']) {
            $out[] = ['field' => 'cover', 'before' => (string) $live['cover_path'], 'after' => (string) $rev['cover_path'], 'image' => true];
        }
        $a = array_column($live['images'], 'path');
        $b = array_column($rev['images'], 'path');
        if ($a !== $b) {
            $out[] = ['field' => 'shots', 'added' => array_values(array_diff($b, $a)), 'removed' => array_values(array_diff($a, $b)), 'reordered' => !array_diff($a, $b) && !array_diff($b, $a)];
        }
        return $out;
    }

    /**
     * Applique une décision. Renvoie null si tout va bien, sinon une clé d'erreur.
     * La décision n'est possible que sur la version en attente courante : deux modérateurs ne peuvent pas décider deux fois.
     */
    public static function decide(int $revId, string $decision, string $note, string $reason, array $moderator): ?string
    {
        if (!in_array($decision, self::DECISIONS, true)) {
            return 'mod.err.decision';
        }
        $note = trim(mb_substr($note, 0, 2000));
        if ($decision !== 'approve' && mb_strlen($note) < 10) {
            return 'mod.err.note';
        }
        if ($decision === 'reject' && !in_array($reason, self::REJECT_REASONS, true)) {
            return 'mod.err.reason';
        }
        $rev = Db::one('SELECT r.id, r.name, r.project_id, p.live_revision_id FROM project_revisions r JOIN projects p ON p.id = r.project_id WHERE r.id = ?', [$revId]);
        if ($rev === null) {
            return 'mod.err.not_found';
        }
        $fullNote = $decision === 'reject' ? t('mod.reason.' . $reason) . ' : ' . $note : $note;
        $mid = (int) $moderator['id'];
        $ok = Db::tx(function () use ($decision, $rev, $revId, $mid, $fullNote) {
            Db::one('SELECT id FROM project_revisions WHERE id = ? FOR UPDATE', [$revId]);
            return match ($decision) {
                'approve' => Projects::approve((int) $rev['project_id'], $revId, $mid, $fullNote !== '' ? $fullNote : null),
                'changes' => Projects::requestChanges($revId, $mid, $fullNote),
                'reject' => Projects::reject($revId, $mid, $fullNote),
            };
        });
        if (!$ok) {
            return 'mod.err.already';
        }
        Audit::log('moderation.' . $decision, 'project', (int) $rev['project_id'], [
            'name' => $rev['name'], 'revision' => $revId, 'edit' => $rev['live_revision_id'] !== null,
            'reason' => $decision === 'reject' ? $reason : null, 'note' => mb_substr($fullNote, 0, 300),
        ]);
        self::notify((int) $rev['project_id'], $decision, $fullNote);
        return null;
    }

    /** E-mail au développeur, dans sa langue préférée. */
    public static function notify(int $projectId, string $decision, string $note): void
    {
        $row = Db::one(
            'SELECT p.id, p.slug, r.name, u.email, u.display_name, u.preferred_lang FROM projects p
             JOIN project_revisions r ON r.id = p.current_revision_id JOIN users u ON u.id = p.owner_id WHERE p.id = ?',
            [$projectId]
        );
        if ($row === null) {
            return;
        }
        $lang = isset(I18n::LANGS[$row['preferred_lang']]) ? $row['preferred_lang'] : 'fr';
        $base = rtrim((string) App::config('base_url', ''), '/');
        $link = $decision === 'approve' ? $base . lurl('/projet/' . $row['slug'], [], $lang) : $base . lurl('/dev/projets/' . $row['id'] . '/modifier', [], $lang);
        $vars = ['name' => $row['display_name'], 'project' => $row['name'], 'note' => $note !== '' ? $note : '—', 'link' => $link];
        Mailer::send($row['email'], I18n::t('mail.mod.' . $decision . '.subject', $vars, $lang), I18n::t('mail.mod.' . $decision . '.body', $vars, $lang));
    }

    /* ---------- Signalements ---------- */

    public const REPORT_ACTIONS = ['dismiss', 'correction', 'forward', 'resolve'];

    public static function handleReport(int $reportId, string $action, string $note, array $user): ?string
    {
        if (!in_array($action, self::REPORT_ACTIONS, true) || ($action === 'resolve' && $user['role'] !== 'admin')) {
            return 'mod.err.decision';
        }
        $note = trim(mb_substr($note, 0, 500));
        if (in_array($action, ['correction', 'forward'], true) && mb_strlen($note) < 10) {
            return 'mod.err.note';
        }
        $rep = Db::one('SELECT * FROM reports WHERE id = ?', [$reportId]);
        if ($rep === null) {
            return 'mod.err.not_found';
        }
        $allowedFrom = $user['role'] === 'admin' ? ['open', 'forwarded'] : ['open'];
        if (!in_array($rep['status'], $allowedFrom, true)) {
            return 'mod.err.already';
        }
        $status = ['dismiss' => 'dismissed', 'correction' => 'resolved', 'forward' => 'forwarded', 'resolve' => 'resolved'][$action];
        $changed = Db::run(
            'UPDATE reports SET status = ?, handled_by = ?, handled_at = NOW(), handling_note = ? WHERE id = ? AND status = ?',
            [$status, $user['id'], $note ?: null, $reportId, $rep['status']]
        )->rowCount();
        if ($changed !== 1) {
            return 'mod.err.already';
        }
        if ($action === 'correction') {
            $project = Db::one('SELECT * FROM projects WHERE id = ?', [$rep['project_id']]);
            Projects::requestChangesOnLive($project, (int) $user['id'], $note);
            self::notify((int) $project['id'], 'changes', $note);
        }
        Audit::log('report.' . $action, 'project', (int) $rep['project_id'], ['report' => $reportId, 'reason' => $rep['reason'], 'note' => $note ?: null]);
        return null;
    }
}
