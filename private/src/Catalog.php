<?php
declare(strict_types=1);

namespace Pepite;

/**
 * Lecture du catalogue public : uniquement la dernière version validée (live_revision_id)
 * des projets non suspendus dont le compte propriétaire est actif.
 */
final class Catalog
{
    public const PER_PAGE = 24;
    public const PRODUCT_LANGS = ['ar', 'fr', 'en', 'kab', 'es', 'de', 'it', 'tr', 'zh'];
    public const PLATFORMS = ['web', 'android', 'ios'];
    /** Colonne de lien officiel pour chaque plateforme. */
    public const URL_COL = ['web' => 'website_url', 'android' => 'android_url', 'ios' => 'ios_url'];

    private static function cols(): string
    {
        $l = I18n::lang();
        return "p.id, p.slug, p.owner_id, p.accent_color, p.live_at, p.approved_at,
            r.id AS rev_id, r.name, r.is_free, r.original_lang, r.product_langs, r.sector, r.keywords,
            r.website_url, r.android_url, r.ios_url, r.logo_path, r.cover_path, r.category_id,
            c.slug AS cat_slug, c.icon AS cat_icon, c.name_{$l} AS cat_name,
            u.display_name AS studio, sp.slug AS studio_slug";
    }

    private const FROM = "FROM projects p
        JOIN project_revisions r ON r.id = p.live_revision_id
        JOIN users u ON u.id = p.owner_id AND u.status = 'active'
        LEFT JOIN studio_profiles sp ON sp.user_id = u.id
        LEFT JOIN categories c ON c.id = r.category_id
        WHERE p.is_suspended = 0";

    /**
     * @param array{q?:string,cat?:string,platform?:string[],lang?:string[],price?:string,sort?:string} $f
     * @return array{items:array,total:int}
     */
    public static function search(array $f, int $page = 1, int $per = self::PER_PAGE): array
    {
        $where = [];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(r.name LIKE ? OR r.keywords LIKE ? OR u.display_name LIKE ? OR r.sector LIKE ?
                OR EXISTS (SELECT 1 FROM project_revision_texts t WHERE t.revision_id = r.id AND (t.tagline LIKE ? OR t.description LIKE ?)))';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if (!empty($f['cat'])) {
            $where[] = 'c.slug = ?';
            $params[] = $f['cat'];
        }
        $plats = array_intersect($f['platform'] ?? [], self::PLATFORMS);
        foreach ($plats as $pl) {
            // Plusieurs plateformes cochées : le projet doit être disponible sur chacune.
            $col = self::URL_COL[$pl];
            $where[] = "r.{$col} IS NOT NULL AND r.{$col} <> ''";
        }
        $langs = array_values(array_intersect($f['lang'] ?? [], self::PRODUCT_LANGS));
        if ($langs) {
            $where[] = '(' . implode(' OR ', array_fill(0, count($langs), 'FIND_IN_SET(?, r.product_langs)')) . ')';
            array_push($params, ...$langs);
        }
        if (($f['price'] ?? '') === 'free') {
            $where[] = 'r.is_free = 1';
        } elseif (($f['price'] ?? '') === 'paid') {
            $where[] = 'r.is_free = 0';
        }
        $sqlWhere = $where ? ' AND ' . implode(' AND ', $where) : '';

        $sort = $f['sort'] ?? '';
        $order = match ($sort) {
            'popular' => '(SELECT COALESCE(SUM(s.views), 0) FROM project_stats_daily s WHERE s.project_id = p.id AND s.day > CURDATE() - INTERVAL 30 DAY) DESC, p.live_at DESC',
            'recent' => 'p.approved_at DESC',
            default => $q !== '' ? '(r.name LIKE ?) DESC, p.approved_at DESC' : 'p.approved_at DESC',
        };
        $orderParams = ($sort === '' && $q !== '') ? ['%' . addcslashes($q, '%_\\') . '%'] : [];

        $total = (int) Db::value('SELECT COUNT(*) ' . self::FROM . $sqlWhere, $params);
        $offset = max(0, ($page - 1) * $per);
        $rows = Db::all('SELECT ' . self::cols() . ' ' . self::FROM . $sqlWhere . " ORDER BY {$order} LIMIT {$per} OFFSET {$offset}", array_merge($params, $orderParams));
        return ['items' => self::hydrate($rows), 'total' => $total];
    }

    public static function latest(int $n): array
    {
        return self::hydrate(Db::all('SELECT ' . self::cols() . ' ' . self::FROM . " ORDER BY p.approved_at DESC LIMIT {$n}"));
    }

    /** Projects in the given order (editorial picks, favourites, campaigns). */
    public static function byIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Db::all('SELECT ' . self::cols() . ' ' . self::FROM . " AND p.id IN ({$in})", $ids);
        $byId = array_column(self::hydrate($rows), null, 'id');
        return array_values(array_filter(array_map(static fn($id) => $byId[$id] ?? null, $ids)));
    }

    public static function editorial(): array
    {
        $ids = Db::all('SELECT project_id FROM editorial_picks ORDER BY sort_order, id');
        return self::byIds(array_column($ids, 'project_id'));
    }

    public static function byOwner(int $ownerId): array
    {
        return self::hydrate(Db::all('SELECT ' . self::cols() . ' ' . self::FROM . ' AND p.owner_id = ? ORDER BY p.approved_at DESC', [$ownerId]));
    }

    public static function similar(array $p, int $n = 3): array
    {
        $rows = Db::all(
            'SELECT ' . self::cols() . ' ' . self::FROM . " AND p.id <> ? ORDER BY (r.category_id <=> ?) DESC, p.approved_at DESC LIMIT {$n}",
            [$p['id'], $p['category_id']]
        );
        return self::hydrate($rows);
    }

    /** Full public project: texts in every language, gallery, studio. */
    public static function find(string $slug): ?array
    {
        $row = Db::one('SELECT ' . self::cols() . ', sp.bio AS studio_bio ' . self::FROM . ' AND p.slug = ?', [$slug]);
        if ($row === null) {
            return null;
        }
        $p = self::hydrate([$row])[0];
        $p['texts'] = array_column(Db::all('SELECT lang, tagline, description, features FROM project_revision_texts WHERE revision_id = ?', [$row['rev_id']]), null, 'lang');
        $p['images'] = Db::all('SELECT path, width, height FROM project_images WHERE revision_id = ? ORDER BY sort_order, id', [$row['rev_id']]);
        return $p;
    }

    public static function categoryCounts(): array
    {
        $rows = Db::all('SELECT r.category_id, COUNT(*) n ' . self::FROM . ' GROUP BY r.category_id');
        return array_column($rows, 'n', 'category_id');
    }

    /** Product languages present in the live catalogue (for the filter). */
    public static function availableLangs(): array
    {
        $found = [];
        foreach (Db::all('SELECT r.product_langs ' . self::FROM) as $r) {
            foreach (explode(',', (string) $r['product_langs']) as $l) {
                $found[trim($l)] = true;
            }
        }
        return array_values(array_filter(self::PRODUCT_LANGS, static fn($l) => isset($found[$l])));
    }

    /** Adds texts in the visitor's language (or the original), platforms and the first visual. */
    private static function hydrate(array $rows): array
    {
        if (!$rows) {
            return [];
        }
        $revIds = array_column($rows, 'rev_id');
        $in = implode(',', array_fill(0, count($revIds), '?'));
        $texts = [];
        foreach (Db::all("SELECT revision_id, lang, tagline FROM project_revision_texts WHERE revision_id IN ({$in})", $revIds) as $t) {
            $texts[$t['revision_id']][$t['lang']] = $t['tagline'];
        }
        $firstImg = [];
        foreach (Db::all("SELECT revision_id, path, width, height FROM project_images WHERE revision_id IN ({$in}) ORDER BY sort_order, id", $revIds) as $im) {
            $firstImg[$im['revision_id']] ??= $im;
        }
        $lang = I18n::lang();
        foreach ($rows as &$r) {
            $tx = $texts[$r['rev_id']] ?? [];
            $useLang = isset($tx[$lang]) ? $lang : (isset($tx[$r['original_lang']]) ? $r['original_lang'] : (string) array_key_first($tx));
            $r['tagline'] = $tx[$useLang] ?? '';
            $r['tagline_lang'] = $useLang ?: $r['original_lang'];
            $r['platforms'] = array_values(array_filter(self::PLATFORMS, static fn($pl) => !empty($r[self::URL_COL[$pl]])));
            $r['image'] = $firstImg[$r['rev_id']] ?? null;
            $r['product_langs_list'] = array_values(array_filter(explode(',', (string) $r['product_langs'])));
        }
        return $rows;
    }

    /** Text block for one language with fallback to the original, flagging the fallback. */
    public static function textFor(array $p, string $field): array
    {
        $lang = I18n::lang();
        $t = $p['texts'][$lang] ?? $p['texts'][$p['original_lang']] ?? reset($p['texts']) ?: [];
        $used = isset($p['texts'][$lang]) ? $lang : ($p['texts'] ? (isset($p['texts'][$p['original_lang']]) ? $p['original_lang'] : (string) array_key_first($p['texts'])) : $lang);
        return ['text' => (string) ($t[$field] ?? ''), 'lang' => $used, 'fallback' => $used !== $lang];
    }

    /** Aperçu d'une version non publiée, avec la même forme que find() (pour le développeur). */
    public static function fromRevision(array $project, int $revId): array
    {
        $l = I18n::lang();
        $row = Db::one(
            "SELECT p.id, p.slug, p.owner_id, COALESCE(x.accent_color, p.accent_color) AS accent_color, COALESCE(p.live_at, NOW()) AS live_at, p.approved_at,
                r.id AS rev_id, r.name, r.is_free, r.original_lang, r.product_langs, r.sector, r.keywords,
                r.website_url, r.android_url, r.ios_url, r.logo_path, r.cover_path, r.category_id,
                c.slug AS cat_slug, c.icon AS cat_icon, c.name_{$l} AS cat_name,
                u.display_name AS studio, sp.slug AS studio_slug, sp.bio AS studio_bio
             FROM projects p JOIN project_revisions r ON r.id = ? AND r.project_id = p.id
             JOIN users u ON u.id = p.owner_id
             LEFT JOIN project_revision_extras x ON x.revision_id = r.id
             LEFT JOIN studio_profiles sp ON sp.user_id = u.id
             LEFT JOIN categories c ON c.id = r.category_id
             WHERE p.id = ?",
            [$revId, $project['id']]
        );
        $p = self::hydrate([$row])[0];
        $p['texts'] = array_column(Db::all('SELECT lang, tagline, description, features FROM project_revision_texts WHERE revision_id = ?', [$revId]), null, 'lang');
        $p['images'] = Db::all('SELECT path, width, height FROM project_images WHERE revision_id = ? ORDER BY sort_order, id', [$revId]);
        return $p;
    }
}
