<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Audit;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\I18n;
use Pepite\Validator;

/** Administration du contenu : tous les projets, catégories, activité des modérateurs. Réservé à l'administrateur. */
final class AdminCatalogController extends Controller
{
    private const PER_PAGE = 30;
    public const STATUSES = ['live', 'pending', 'changes_requested', 'draft', 'rejected', 'suspended'];
    /** Icônes proposées pour une catégorie (présentes dans partials/icons.php). */
    public const ICONS = ['grid', 'car', 'pulse', 'book', 'coins', 'bag', 'mountain', 'brief', 'game', 'code', 'compass', 'home', 'heart', 'star', 'chart', 'users', 'lang', 'store', 'sparkle', 'megaphone', 'mail', 'shield'];

    private function admin(): array
    {
        return $this->requireRole('admin');
    }

    /* ---------- Projets ---------- */

    public function projects(): void
    {
        $this->admin();
        $q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100));
        $status = in_array($_GET['statut'] ?? '', self::STATUSES, true) ? $_GET['statut'] : '';
        $cat = (int) ($_GET['cat'] ?? 0);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $lang = I18n::lang();

        $where = [];
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(r.name LIKE ? OR u.display_name LIKE ? OR u.email LIKE ? OR p.slug LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $where[] = match ($status) {
            'live' => 'p.live_revision_id IS NOT NULL AND p.is_suspended = 0',
            'suspended' => 'p.is_suspended = 1',
            'draft' => "cur.status = 'draft' AND p.live_revision_id IS NULL AND p.is_suspended = 0",
            'pending', 'changes_requested', 'rejected' => 'cur.status = ? AND p.is_suspended = 0',
            default => '1 = 1',
        };
        if (in_array($status, ['pending', 'changes_requested', 'rejected'], true)) {
            $params[] = $status;
        }
        if ($cat > 0) {
            $where[] = 'r.category_id = ?';
            $params[] = $cat;
        }
        $from = "FROM projects p
             JOIN project_revisions cur ON cur.id = p.current_revision_id
             JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
             JOIN users u ON u.id = p.owner_id
             LEFT JOIN categories c ON c.id = r.category_id
             WHERE " . implode(' AND ', $where);
        $total = (int) Db::value("SELECT COUNT(*) {$from}", $params);
        $offset = ($page - 1) * self::PER_PAGE;
        $rows = Db::all(
            "SELECT p.id, p.slug, p.is_suspended, p.is_demo, p.live_revision_id, p.current_revision_id, p.accent_color, p.updated_at,
                    cur.status AS cur_status, r.name, r.logo_path, u.id AS owner_id, u.display_name AS owner, c.name_{$lang} AS cat_name,
                    (SELECT COALESCE(SUM(s.views),0) FROM project_stats_daily s WHERE s.project_id = p.id AND s.day > CURDATE() - INTERVAL 30 DAY) AS v30,
                    (SELECT COUNT(*) FROM reports rp WHERE rp.project_id = p.id AND rp.status IN ('open','forwarded')) AS open_reports,
                    (SELECT 1 FROM campaigns k WHERE k.project_id = p.id AND k.cancelled_at IS NULL AND k.starts_at <= NOW() AND k.ends_at > NOW() LIMIT 1) AS sponsored
             {$from} ORDER BY p.updated_at DESC, p.id DESC LIMIT " . self::PER_PAGE . " OFFSET {$offset}",
            $params
        );
        $counts = Db::one(
            "SELECT SUM(p.live_revision_id IS NOT NULL AND p.is_suspended = 0) live, SUM(p.is_suspended = 1) suspended,
                    SUM(cur.status = 'pending' AND p.is_suspended = 0) pending, SUM(cur.status = 'changes_requested' AND p.is_suspended = 0) changes_requested,
                    SUM(cur.status = 'draft' AND p.live_revision_id IS NULL AND p.is_suspended = 0) draft, SUM(cur.status = 'rejected' AND p.is_suspended = 0) rejected,
                    COUNT(*) total
             FROM projects p JOIN project_revisions cur ON cur.id = p.current_revision_id"
        );
        $this->space('admin/projects', [
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'filters' => ['q' => $q, 'statut' => $status, 'cat' => $cat ?: ''], 'counts' => $counts,
            'categories' => Db::all("SELECT id, name_{$lang} AS name FROM categories ORDER BY sort_order, id"),
        ], t('menu.projects'), 'projects');
    }

    /* ---------- Catégories ---------- */

    public function categories(): void
    {
        $this->admin();
        $rows = Db::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM projects p JOIN project_revisions r ON r.id = p.live_revision_id WHERE r.category_id = c.id AND p.is_suspended = 0) AS live,
                    (SELECT COUNT(*) FROM project_revisions r WHERE r.category_id = c.id) AS used
             FROM categories c ORDER BY c.sort_order, c.id"
        );
        $edit = isset($_GET['modifier']) ? Db::one('SELECT * FROM categories WHERE id = ?', [(int) $_GET['modifier']]) : null;
        $this->space('admin/categories', ['rows' => $rows, 'edit' => $edit, 'icons' => self::ICONS], t('menu.categories'), 'categories');
    }

    public function saveCategory(): void
    {
        $this->admin();
        $in = $this->input();
        $id = (int) ($in['id'] ?? 0);
        $in['slug'] = strtolower(trim($in['slug'] ?? ''));
        if ($in['slug'] === '') {
            $in['slug'] = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $in['name_fr'] ?? ''))), '-');
        }
        $back = '/admin/categories' . ($id ? '?modifier=' . $id : '');
        $v = (new Validator($in))
            ->required('name_fr', 'name_ar', 'name_en')
            ->between('name_fr', 2, 80)->between('name_ar', 2, 80)->between('name_en', 2, 80)
            ->in('icon', self::ICONS)
            ->custom('slug', (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $in['slug']) && strlen($in['slug']) <= 60 && strlen($in['slug']) >= 2, 'admin.cat.err.slug')
            ->custom('slug', !Db::value('SELECT 1 FROM categories WHERE slug = ? AND id <> ?', [$in['slug'], $id]), 'admin.cat.err.slug_taken');
        if ($v->fails()) {
            back_with($in, $v->errors(), $back);
        }
        $data = [$in['slug'], $in['icon'], trim($in['name_fr']), trim($in['name_ar']), trim($in['name_en']), !empty($in['is_active']) ? 1 : 0];
        if ($id) {
            if (!Db::value('SELECT 1 FROM categories WHERE id = ?', [$id])) {
                throw new HttpException(404);
            }
            Db::run('UPDATE categories SET slug = ?, icon = ?, name_fr = ?, name_ar = ?, name_en = ?, is_active = ? WHERE id = ?', [...$data, $id]);
        } else {
            $id = Db::insert(
                'INSERT INTO categories (slug, icon, name_fr, name_ar, name_en, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [...$data, 10 + (int) Db::value('SELECT COALESCE(MAX(sort_order), 0) FROM categories')]
            );
        }
        Audit::log('category.saved', 'category', $id, ['name' => trim($in['name_fr'])]);
        flash('success', t('admin.cat.saved'));
        redirect_to('/admin/categories');
    }

    public function moveCategory(string $id, string $action): void
    {
        $this->admin();
        $cid = (int) $id;
        if ($action === 'supprimer') {
            $c = Db::one('SELECT * FROM categories WHERE id = ?', [$cid]);
            if ($c === null) {
                throw new HttpException(404);
            }
            // Une catégorie déjà utilisée par une fiche (même ancienne version) se désactive, elle ne se supprime pas.
            if (Db::value('SELECT 1 FROM project_revisions WHERE category_id = ? LIMIT 1', [$cid])) {
                flash('error', t('admin.cat.err.used'));
            } else {
                Db::run('DELETE FROM categories WHERE id = ?', [$cid]);
                Audit::log('category.deleted', 'category', $cid, ['name' => $c['name_fr']]);
                flash('success', t('admin.cat.deleted'));
            }
            redirect_to('/admin/categories');
        }
        Db::tx(static function () use ($cid, $action) {
            $ids = array_map('intval', array_column(Db::all('SELECT id FROM categories ORDER BY sort_order, id FOR UPDATE'), 'id'));
            $i = array_search($cid, $ids, true);
            $j = $action === 'monter' ? $i - 1 : $i + 1;
            if ($i !== false && isset($ids[$j])) {
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            }
            foreach ($ids as $k => $x) {
                Db::run('UPDATE categories SET sort_order = ? WHERE id = ?', [($k + 1) * 10, $x]);
            }
        });
        redirect_to('/admin/categories');
    }

    /* ---------- Modérateurs ---------- */

    public function moderators(): void
    {
        $this->admin();
        $rows = Db::all(
            "SELECT u.id, u.display_name, u.email, u.role, u.status, u.last_login_at,
                    SUM(a.action LIKE 'moderation.%') AS decisions,
                    SUM(a.action LIKE 'moderation.%' AND a.created_at > NOW() - INTERVAL 30 DAY) AS decisions30,
                    SUM(a.action = 'moderation.approve') AS approved,
                    SUM(a.action = 'moderation.changes') AS changes,
                    SUM(a.action = 'moderation.reject') AS rejected,
                    SUM(a.action LIKE 'report.%') AS reports,
                    MAX(CASE WHEN a.action LIKE 'moderation.%' OR a.action LIKE 'report.%' THEN a.created_at END) AS last_action
             FROM users u LEFT JOIN audit_log a ON a.actor_id = u.id AND (a.action LIKE 'moderation.%' OR a.action LIKE 'report.%')
             WHERE u.role IN ('moderator','admin')
             GROUP BY u.id ORDER BY u.role = 'moderator' DESC, decisions30 DESC, u.display_name"
        );
        $pending = (int) Db::value("SELECT COUNT(*) FROM project_revisions WHERE status = 'pending'");
        $this->space('admin/moderators', ['rows' => $rows, 'pending' => $pending], t('menu.moderators'), 'moderators');
    }
}
