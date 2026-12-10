<?php
declare(strict_types=1);

namespace Pepite;

/**
 * Cycle de vie d'une fiche.
 *  - live_revision_id : dernière version validée, seule visible du public.
 *  - current_revision_id : version de travail du développeur.
 * Modifier une fiche en ligne crée une copie de travail : la version validée reste en ligne
 * jusqu'à la validation de la nouvelle.
 */
final class Projects
{
    public const LISTING_LANGS = ['fr', 'ar', 'en'];
    public const MAX_SHOTS = 8;

    public static function forOwner(int $projectId, int $ownerId): ?array
    {
        return Db::one('SELECT * FROM projects WHERE id = ? AND owner_id = ?', [$projectId, $ownerId]);
    }

    public static function revision(int $revId): ?array
    {
        $r = Db::one('SELECT r.*, x.accent_color AS draft_color FROM project_revisions r LEFT JOIN project_revision_extras x ON x.revision_id = r.id WHERE r.id = ?', [$revId]);
        if ($r === null) {
            return null;
        }
        $r['texts'] = array_column(Db::all('SELECT lang, tagline, description, features FROM project_revision_texts WHERE revision_id = ?', [$revId]), null, 'lang');
        $r['images'] = Db::all('SELECT id, path, width, height, sort_order FROM project_images WHERE revision_id = ? ORDER BY sort_order, id', [$revId]);
        return $r;
    }

    /** Statut vu par le développeur et prochaine action possible. */
    public static function devState(array $project, ?array $rev): array
    {
        $live = $project['live_revision_id'] !== null;
        if ((int) $project['is_suspended'] === 1) {
            return ['key' => 'suspended', 'live' => false, 'editable' => false];
        }
        $status = $rev['status'] ?? 'draft';
        $isLiveRev = $live && $rev && (int) $rev['id'] === (int) $project['live_revision_id'];
        return [
            'key' => $isLiveRev ? 'approved' : ($status === 'approved' ? 'approved' : $status),
            'live' => $live,
            'editing_live' => $live && !$isLiveRev,
            'editable' => in_array($status, ['draft', 'changes_requested', 'approved'], true) || $isLiveRev,
        ];
    }

    public static function uniqueSlug(string $name, ?int $exceptProject = null): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(self::ascii($name))), '-') ?: 'projet';
        $base = substr($base, 0, 80);
        $slug = $base;
        for ($i = 2; Db::value('SELECT 1 FROM projects WHERE slug = ? AND id <> ?', [$slug, $exceptProject ?? 0]); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    private static function ascii(string $s): string
    {
        $t = function_exists('transliterator_transliterate') ? transliterator_transliterate('Any-Latin; Latin-ASCII', $s) : @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        return is_string($t) ? $t : $s;
    }

    /** Page studio créée automatiquement à la première fiche. */
    public static function ensureStudio(array $user): string
    {
        $slug = Db::value('SELECT slug FROM studio_profiles WHERE user_id = ?', [$user['id']]);
        if ($slug) {
            return (string) $slug;
        }
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(self::ascii($user['display_name']))), '-') ?: 'studio';
        $slug = substr($base, 0, 70);
        for ($i = 2; Db::value('SELECT 1 FROM studio_profiles WHERE slug = ?', [$slug]); $i++) {
            $slug = substr($base, 0, 70) . '-' . $i;
        }
        Db::run('INSERT INTO studio_profiles (user_id, slug, bio_lang) VALUES (?, ?, ?)', [$user['id'], $slug, $user['preferred_lang'] ?? 'fr']);
        return $slug;
    }

    public static function create(array $user, string $name): int
    {
        self::ensureStudio($user);
        return Db::tx(function () use ($user, $name) {
            $pid = Db::insert('INSERT INTO projects (owner_id, slug) VALUES (?, ?)', [$user['id'], self::uniqueSlug($name)]);
            $rid = Db::insert(
                "INSERT INTO project_revisions (project_id, status, name, original_lang, created_by) VALUES (?, 'draft', ?, ?, ?)",
                [$pid, mb_substr($name, 0, 80), in_array($user['preferred_lang'], self::LISTING_LANGS, true) ? $user['preferred_lang'] : 'fr', $user['id']]
            );
            Db::run('UPDATE projects SET current_revision_id = ? WHERE id = ?', [$rid, $pid]);
            return $pid;
        });
    }

    /**
     * Révision modifiable par le développeur. Si la version de travail est la version en ligne
     * (ou une version refusée), une copie de travail est créée : la version en ligne n'est jamais touchée.
     */
    public static function workingRevision(array $project, int $userId): int
    {
        $cur = Db::one('SELECT * FROM project_revisions WHERE id = ?', [$project['current_revision_id']]);
        $copyNeeded = $cur === null
            || ($project['live_revision_id'] !== null && (int) $cur['id'] === (int) $project['live_revision_id'])
            || $cur['status'] === 'rejected';
        if (!$copyNeeded) {
            return (int) $cur['id'];
        }
        return Db::tx(function () use ($cur, $project, $userId) {
            $rid = Db::insert(
                "INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs,
                    website_url, android_url, ios_url, logo_path, cover_path, created_by)
                 SELECT project_id, 'draft', name, category_id, sector, keywords, is_free, original_lang, product_langs,
                    website_url, android_url, ios_url, logo_path, cover_path, ? FROM project_revisions WHERE id = ?",
                [$userId, $cur['id']]
            );
            Db::run('INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) SELECT ?, lang, tagline, description, features FROM project_revision_texts WHERE revision_id = ?', [$rid, $cur['id']]);
            Db::run('INSERT INTO project_images (revision_id, path, width, height, sort_order) SELECT ?, path, width, height, sort_order FROM project_images WHERE revision_id = ?', [$rid, $cur['id']]);
            $color = Db::value('SELECT accent_color FROM project_revision_extras WHERE revision_id = ?', [$cur['id']]) ?: $project['accent_color'];
            Db::run('INSERT INTO project_revision_extras (revision_id, accent_color) VALUES (?, ?)', [$rid, $color]);
            Db::run('UPDATE projects SET current_revision_id = ? WHERE id = ?', [$rid, $project['id']]);
            return $rid;
        });
    }

    /** Liste des problèmes empêchant la soumission (clés de traduction par champ). */
    public static function submissionErrors(array $rev): array
    {
        $e = [];
        $len = static fn(?string $s) => mb_strlen(trim((string) $s));
        if ($len($rev['name']) < 2) {
            $e['name'] = ['key' => 'val.min', 'vars' => ['n' => 2]];
        }
        if (empty($rev['category_id'])) {
            $e['category_id'] = ['key' => 'val.required'];
        }
        if (empty($rev['logo_path'])) {
            $e['logo'] = ['key' => 'dev.err.logo'];
        }
        if (trim((string) $rev['product_langs']) === '') {
            $e['product_langs'] = ['key' => 'dev.err.product_langs'];
        }
        $orig = $rev['original_lang'];
        $t = $rev['texts'][$orig] ?? null;
        if (!$t || $len($t['tagline']) < 10) {
            $e['tagline_' . $orig] = ['key' => 'val.min', 'vars' => ['n' => 10]];
        }
        if (!$t || $len($t['description']) < 80) {
            $e['description_' . $orig] = ['key' => 'dev.err.description', 'vars' => ['n' => 80]];
        }
        foreach ($rev['texts'] as $lang => $tx) {
            if ($lang === $orig) {
                continue;
            }
            if (($len($tx['tagline']) > 0) !== ($len($tx['description']) > 0)) {
                $e['description_' . $lang] = ['key' => 'dev.err.translation_incomplete'];
            }
        }
        $links = 0;
        foreach (['website_url' => 'web', 'android_url' => 'android', 'ios_url' => 'ios'] as $col => $kind) {
            $u = trim((string) $rev[$col]);
            if ($u === '') {
                continue;
            }
            if (!self::validLink($kind, $u)) {
                $e[$col] = ['key' => 'dev.err.link.' . $kind];
            } else {
                $links++;
            }
        }
        if ($links === 0 && !isset($e['website_url'], $e['android_url'], $e['ios_url'])) {
            $e['links'] = ['key' => 'dev.err.links'];
        }
        return $e;
    }

    /** Liens officiels uniquement : HTTPS, Google Play pour Android, App Store pour iOS. */
    public static function validLink(string $kind, string $url): bool
    {
        if (mb_strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false || !preg_match('#^https://#i', $url)) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return match ($kind) {
            'android' => $host === 'play.google.com' && preg_match('#/store/apps/details\?(?:.*&)?id=[A-Za-z0-9_.]+#', $url) === 1,
            'ios' => in_array($host, ['apps.apple.com', 'itunes.apple.com'], true) && preg_match('#/id\d{5,}#', $url) === 1,
            default => str_contains($host, '.') && !in_array($host, ['play.google.com', 'apps.apple.com'], true),
        };
    }

    public static function submit(int $revId): void
    {
        Db::run("UPDATE project_revisions SET status = 'pending', submitted_at = NOW(), decided_at = NULL, decided_by = NULL WHERE id = ? AND status IN ('draft','changes_requested')", [$revId]);
    }

    public static function withdraw(int $revId): void
    {
        Db::run("UPDATE project_revisions SET status = 'draft', submitted_at = NULL WHERE id = ? AND status = 'pending'", [$revId]);
    }

    /** Validation (utilisée par la modération) : la version devient la version en ligne. */
    public static function approve(int $projectId, int $revId, ?int $moderatorId, ?string $note = null): bool
    {
        return Db::tx(function () use ($projectId, $revId, $moderatorId, $note) {
            $p = Db::one('SELECT * FROM projects WHERE id = ? FOR UPDATE', [$projectId]);
            $status = Db::value('SELECT status FROM project_revisions WHERE id = ? AND project_id = ? FOR UPDATE', [$revId, $projectId]);
            // Seule une version en attente, et qui est la version de travail du projet, peut être validée (pas de double décision).
            if ($p === null || $status !== 'pending' || (int) $p['current_revision_id'] !== $revId) {
                return false;
            }
            $old = $p['live_revision_id'];
            if ($old && (int) $old !== $revId) {
                Db::run("UPDATE project_revisions SET status = 'superseded' WHERE id = ?", [$old]);
            }
            Db::run("UPDATE project_revisions SET status = 'approved', decided_at = NOW(), decided_by = ?, decision_note = ? WHERE id = ?", [$moderatorId, $note, $revId]);
            $color = Db::value('SELECT accent_color FROM project_revision_extras WHERE revision_id = ?', [$revId]);
            Db::run(
                'UPDATE projects SET live_revision_id = ?, current_revision_id = ?, live_at = NOW(), approved_at = COALESCE(approved_at, NOW()), accent_color = COALESCE(?, accent_color) WHERE id = ?',
                [$revId, $revId, $color ?: null, $projectId]
            );
            if ($old && (int) $old !== $revId) {
                self::cleanupRevisionFiles((int) $old);
            }
            return true;
        });
    }

    /** Fichiers d'une ancienne version qui ne servent plus à aucune autre version. */
    public static function cleanupRevisionFiles(int $revId): void
    {
        $r = Db::one('SELECT logo_path, cover_path FROM project_revisions WHERE id = ?', [$revId]);
        $paths = array_column(Db::all('SELECT path FROM project_images WHERE revision_id = ?', [$revId]), 'path');
        $paths[] = $r['logo_path'] ?? null;
        $paths[] = $r['cover_path'] ?? null;
        // L'ancienne version est conservée pour l'historique mais ne retient plus ses fichiers.
        Db::run('DELETE FROM project_images WHERE revision_id = ?', [$revId]);
        Db::run('UPDATE project_revisions SET logo_path = NULL, cover_path = NULL WHERE id = ?', [$revId]);
        foreach (array_unique(array_filter($paths)) as $path) {
            Uploads::deleteIfUnused($path);
        }
    }

    /** Suppression d'une fiche jamais publiée, avec ses fichiers. */
    public static function deleteDraftProject(array $project): bool
    {
        if ($project['live_revision_id'] !== null) {
            return false;
        }
        $paths = array_column(Db::all('SELECT i.path FROM project_images i JOIN project_revisions r ON r.id = i.revision_id WHERE r.project_id = ?', [$project['id']]), 'path');
        foreach (Db::all('SELECT logo_path, cover_path FROM project_revisions WHERE project_id = ?', [$project['id']]) as $r) {
            array_push($paths, $r['logo_path'], $r['cover_path']);
        }
        Db::run('DELETE FROM projects WHERE id = ?', [$project['id']]);
        foreach (array_unique(array_filter($paths)) as $path) {
            Uploads::deleteIfUnused($path);
        }
        $dir = Uploads::root() . '/p/' . (int) $project['id'];
        if (is_dir($dir) && count(scandir($dir)) === 2) {
            @rmdir($dir);
        }
        return true;
    }

    /** Statistiques des N derniers jours d'un projet, jour par jour. */
    public static function stats(int $projectId, int $days = 30): array
    {
        $rows = array_column(Db::all(
            'SELECT day, views, favorites, clicks_web, clicks_android, clicks_ios FROM project_stats_daily WHERE project_id = ? AND day > CURDATE() - INTERVAL ? DAY',
            [$projectId, $days]
        ), null, 'day');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} day"));
            $out[$d] = array_map('intval', array_intersect_key($rows[$d] ?? [], array_flip(['views', 'favorites', 'clicks_web', 'clicks_android', 'clicks_ios'])))
                + ['views' => 0, 'favorites' => 0, 'clicks_web' => 0, 'clicks_android' => 0, 'clicks_ios' => 0];
        }
        return $out;
    }

    /** Décisions de modération autres que la validation (le motif est montré au développeur). */
    public static function requestChanges(int $revId, ?int $moderatorId, string $note): bool
    {
        return Db::run("UPDATE project_revisions SET status = 'changes_requested', decided_at = NOW(), decided_by = ?, decision_note = ? WHERE id = ? AND status = 'pending'", [$moderatorId, $note, $revId])->rowCount() === 1;
    }

    public static function reject(int $revId, ?int $moderatorId, string $note): bool
    {
        return Db::run("UPDATE project_revisions SET status = 'rejected', decided_at = NOW(), decided_by = ?, decision_note = ? WHERE id = ? AND status = 'pending'", [$moderatorId, $note, $revId])->rowCount() === 1;
    }

    /**
     * Correction demandée sur une fiche en ligne (après un signalement) : la version en ligne reste visible,
     * une copie de travail passe en « correction demandée » avec le message du modérateur.
     */
    public static function requestChangesOnLive(array $project, ?int $moderatorId, string $note): void
    {
        Db::tx(function () use ($project, $moderatorId, $note) {
            $rid = self::workingRevision($project, (int) $project['owner_id']);
            Db::run("UPDATE project_revisions SET status = 'changes_requested', decided_at = NOW(), decided_by = ?, decision_note = ?, submitted_at = NULL WHERE id = ?", [$moderatorId, $note, $rid]);
        });
    }
}
