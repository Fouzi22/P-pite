<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Audit;
use Pepite\Auth;
use Pepite\Catalog;
use Pepite\Stats;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\Settings;
use Pepite\Validator;

final class AdminController extends Controller
{
    private const PER_PAGE = 25;

    public function overview(): void
    {
        $this->requireRole('admin');
        $byRole = [];
        foreach (Db::all("SELECT role, COUNT(*) n FROM users WHERE status = 'active' GROUP BY role") as $r) {
            $byRole[$r['role']] = (int) $r['n'];
        }
        $stats = [
            'byRole' => $byRole + array_fill_keys(Auth::ROLES, 0),
            'newWeek' => (int) Db::value('SELECT COUNT(*) FROM users WHERE created_at > NOW() - INTERVAL 7 DAY'),
            'suspended' => (int) Db::value("SELECT COUNT(*) FROM users WHERE status = 'suspended'"),
        ];
        $recent = Db::all(
            "SELECT a.*, u.display_name AS actor_name, t.display_name AS target_name FROM audit_log a
             LEFT JOIN users u ON u.id = a.actor_id
             LEFT JOIN users t ON a.target_type = 'user' AND t.id = a.target_id
             ORDER BY a.id DESC LIMIT 8"
        );
        $missing = Db::missingMigrations();
        $paymentReady = Settings::get('ccp_rib') !== '' && Settings::get('receipt_email') !== '' && Settings::get('ccp_holder_last_name') !== '';
        $catalog = [
            'live' => (int) Db::value("SELECT COUNT(*) FROM projects p JOIN users u ON u.id = p.owner_id AND u.status = 'active' WHERE p.live_revision_id IS NOT NULL AND p.is_suspended = 0"),
            'pending' => (int) Db::value("SELECT COUNT(*) FROM project_revisions WHERE status = 'pending'"),
            'oldest' => Db::value("SELECT MIN(submitted_at) FROM project_revisions WHERE status = 'pending'"),
            'reports' => (int) Db::value("SELECT COUNT(*) FROM reports WHERE status IN ('open','forwarded')"),
        ];
        $top = Stats::top(30, 5);
        $names = array_column(Catalog::byIds(array_column($top, 'project_id')), null, 'id');
        $top = array_values(array_filter(array_map(static fn($t) => isset($names[$t['project_id']]) ? $t + ['p' => $names[$t['project_id']]] : null, $top)));
        $this->space('admin/overview', ['stats' => $stats, 'recent' => $recent, 'paymentReady' => $paymentReady, 'catalog' => $catalog, 'top' => $top, 'boost' => \Pepite\Boost::adminStats(), 'missing' => $missing], t('admin.overview'), 'overview');
    }

    public function users(): void
    {
        $this->requireRole('admin');
        $q = trim((string) ($_GET['q'] ?? ''));
        $role = in_array($_GET['role'] ?? '', Auth::ROLES, true) ? $_GET['role'] : '';
        $status = in_array($_GET['status'] ?? '', ['active', 'suspended'], true) ? $_GET['status'] : '';
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(email LIKE ? OR display_name LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        if ($role !== '') {
            $where[] = 'role = ?';
            $params[] = $role;
        }
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total = (int) Db::value("SELECT COUNT(*) FROM users {$sqlWhere}", $params);
        $offset = ($page - 1) * self::PER_PAGE;
        $rows = Db::all(
            "SELECT id, email, display_name, role, status, created_at, last_login_at FROM users {$sqlWhere} ORDER BY id DESC LIMIT " . self::PER_PAGE . " OFFSET {$offset}",
            $params
        );
        $this->space('admin/users', [
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'filters' => ['q' => $q, 'role' => $role, 'status' => $status],
        ], t('admin.users'), 'users');
    }

    private function findUser(string $id): array
    {
        $u = Db::one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if ($u === null) {
            throw new HttpException(404);
        }
        return $u;
    }

    public function user(string $id): void
    {
        $this->requireRole('admin');
        $u = $this->findUser($id);
        $history = Db::all(
            "SELECT a.*, x.display_name AS actor_name FROM audit_log a LEFT JOIN users x ON x.id = a.actor_id
             WHERE a.target_type = 'user' AND a.target_id = ? ORDER BY a.id DESC LIMIT 20",
            [$u['id']]
        );
        $this->space('admin/user', ['u' => $u, 'history' => $history, 'self' => (int) $u['id'] === Auth::id()], $u['display_name'], 'users');
    }

    /**
     * Applies a change to an account while keeping at least one active administrator.
     * Runs under a row lock so two admins cannot demote each other at the same time.
     */
    private function guarded(array $target, callable $change): ?string
    {
        if ((int) $target['id'] === Auth::id()) {
            return 'admin.error.self';
        }
        return Db::tx(function () use ($target, $change) {
            $admins = Db::all("SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE");
            $fresh = Db::one('SELECT * FROM users WHERE id = ? FOR UPDATE', [$target['id']]);
            $isActiveAdmin = $fresh['role'] === 'admin' && $fresh['status'] === 'active';
            $after = $change($fresh, true);
            $stillActiveAdmin = ($after['role'] ?? $fresh['role']) === 'admin' && ($after['status'] ?? $fresh['status']) === 'active';
            if ($isActiveAdmin && !$stillActiveAdmin && count($admins) <= 1) {
                return 'admin.error.last_admin';
            }
            $change($fresh, false);
            return null;
        });
    }

    public function changeRole(string $id): void
    {
        $this->requireRole('admin');
        $u = $this->findUser($id);
        $role = (string) ($_POST['role'] ?? '');
        if (!in_array($role, Auth::ROLES, true)) {
            throw new HttpException(422);
        }
        if ($role === $u['role']) {
            redirect_to('/admin/utilisateurs/' . $u['id']);
        }
        $error = $this->guarded($u, function (array $fresh, bool $dryRun) use ($role) {
            if (!$dryRun) {
                Db::run('UPDATE users SET role = ? WHERE id = ?', [$role, $fresh['id']]);
            }
            return ['role' => $role];
        });
        if ($error) {
            flash('error', t($error));
        } else {
            Audit::log('user.role_changed', 'user', (int) $u['id'], ['from' => $u['role'], 'to' => $role]);
            flash('success', t('admin.user.role_saved', ['name' => $u['display_name'], 'role' => role_label($role)]));
        }
        redirect_to('/admin/utilisateurs/' . $u['id']);
    }

    public function suspend(string $id): void
    {
        $this->requireRole('admin');
        $u = $this->findUser($id);
        $in = $this->input();
        $v = (new Validator($in))->required('reason')->between('reason', 3, 255);
        if ($v->fails()) {
            back_with($in, $v->errors(), '/admin/utilisateurs/' . $u['id']);
        }
        $reason = trim($in['reason']);
        $error = $this->guarded($u, function (array $fresh, bool $dryRun) use ($reason) {
            if (!$dryRun) {
                Db::run("UPDATE users SET status = 'suspended', suspended_reason = ?, session_version = session_version + 1 WHERE id = ?", [$reason, $fresh['id']]);
            }
            return ['status' => 'suspended'];
        });
        if ($error) {
            flash('error', t($error));
        } else {
            Audit::log('user.suspended', 'user', (int) $u['id'], ['reason' => $reason]);
            flash('success', t('admin.user.suspended', ['name' => $u['display_name']]));
        }
        redirect_to('/admin/utilisateurs/' . $u['id']);
    }

    public function restore(string $id): void
    {
        $this->requireRole('admin');
        $u = $this->findUser($id);
        if ((int) $u['id'] === Auth::id()) {
            flash('error', t('admin.error.self'));
            redirect_to('/admin/utilisateurs/' . $u['id']);
        }
        Db::run("UPDATE users SET status = 'active', suspended_reason = NULL WHERE id = ?", [$u['id']]);
        Audit::log('user.restored', 'user', (int) $u['id']);
        flash('success', t('admin.user.restored', ['name' => $u['display_name']]));
        redirect_to('/admin/utilisateurs/' . $u['id']);
    }

    public function log(): void
    {
        $this->requireRole('admin');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $total = (int) Db::value('SELECT COUNT(*) FROM audit_log');
        $offset = ($page - 1) * 50;
        $rows = Db::all(
            "SELECT a.*, u.display_name AS actor_name, t.display_name AS target_name FROM audit_log a
             LEFT JOIN users u ON u.id = a.actor_id
             LEFT JOIN users t ON a.target_type = 'user' AND t.id = a.target_id
             ORDER BY a.id DESC LIMIT 50 OFFSET {$offset}"
        );
        $this->space('admin/log', ['rows' => $rows, 'page' => $page, 'pages' => max(1, (int) ceil($total / 50))], t('admin.log'), 'log');
    }

    public function settings(): void
    {
        $this->requireRole('admin');
        $this->space('admin/settings', ['s' => Settings::all()], t('admin.settings'), 'settings');
    }

    public function saveSettings(): void
    {
        $this->requireRole('admin');
        $in = $this->input();
        $in['ccp_rib'] = preg_replace('/\s+/', ' ', trim($in['ccp_rib'] ?? ''));
        $digits = preg_replace('/\D/', '', $in['ccp_rib']);
        $v = (new Validator($in))
            ->required('site_name')
            ->between('site_name', 2, 80)
            ->email('contact_email')
            ->email('receipt_email')
            ->between('ccp_holder_last_name', 0, 80)
            ->between('ccp_holder_first_name', 0, 80)
            ->custom('ccp_rib', $in['ccp_rib'] === '' || (strlen($digits) === 20 && preg_match('/^[\d ]+$/', $in['ccp_rib'])), 'admin.settings.error.rib')
            ->custom('order_expiry_days', ctype_digit($in['order_expiry_days'] ?? '') && (int) $in['order_expiry_days'] >= 1 && (int) $in['order_expiry_days'] <= 60, 'admin.settings.error.expiry');
        if ($v->fails()) {
            back_with($in, $v->errors(), '/admin/parametres');
        }
        $values = array_intersect_key(array_map('trim', $in), Settings::KEYS);
        $values['ccp_holder_last_name'] = mb_strtoupper($values['ccp_holder_last_name']);
        $changed = Settings::save($values);
        if ($changed) {
            Audit::log('settings.updated', 'settings', null, ['fields' => $changed]);
        }
        flash('success', t('admin.settings.saved'));
        redirect_to('/admin/parametres');
    }

    /* ---------- Sélection de la rédaction (jamais vendue) ---------- */

    public function selections(): void
    {
        $this->requireRole('admin');
        $picks = Db::all('SELECT id, project_id, sort_order FROM editorial_picks ORDER BY sort_order, id');
        $projects = array_column(Catalog::byIds(array_column($picks, 'project_id')), null, 'id');
        $q = trim((string) ($_GET['q'] ?? ''));
        $results = $q !== '' ? Catalog::search(['q' => $q], 1, 10)['items'] : [];
        $this->space('admin/selections', [
            'picks' => $picks, 'projects' => $projects, 'q' => $q,
            'results' => $results, 'picked' => array_map('intval', array_column($picks, 'project_id')),
        ], t('admin.sel.title'), 'selections');
    }

    public function addSelection(): void
    {
        $this->requireRole('admin');
        $pid = (int) ($_POST['project_id'] ?? 0);
        $p = Catalog::byIds([$pid])[0] ?? null;
        if ($p === null) {
            throw new HttpException(404);
        }
        $max = (int) Db::value('SELECT COALESCE(MAX(sort_order), 0) FROM editorial_picks');
        Db::run('INSERT IGNORE INTO editorial_picks (project_id, sort_order, created_by) VALUES (?, ?, ?)', [$pid, $max + 10, Auth::id()]);
        Audit::log('selection.added', 'project', $pid, ['name' => $p['name']]);
        flash('success', t('admin.sel.added', ['name' => $p['name']]));
        redirect_to('/admin/selections');
    }

    public function moveSelection(string $id, string $action): void
    {
        $this->requireRole('admin');
        $pick = Db::one('SELECT * FROM editorial_picks WHERE id = ?', [(int) $id]);
        if ($pick === null) {
            throw new HttpException(404);
        }
        if ($action === 'retirer') {
            Db::run('DELETE FROM editorial_picks WHERE id = ?', [$pick['id']]);
            Audit::log('selection.removed', 'project', (int) $pick['project_id']);
            flash('success', t('admin.sel.removed'));
            redirect_to('/admin/selections');
        }
        Db::tx(function () use ($pick, $action) {
            $all = Db::all('SELECT id FROM editorial_picks ORDER BY sort_order, id FOR UPDATE');
            $ids = array_map('intval', array_column($all, 'id'));
            $i = array_search((int) $pick['id'], $ids, true);
            $j = $action === 'monter' ? $i - 1 : $i + 1;
            if ($i !== false && isset($ids[$j])) {
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            }
            foreach ($ids as $k => $pid) {
                Db::run('UPDATE editorial_picks SET sort_order = ? WHERE id = ?', [($k + 1) * 10, $pid]);
            }
        });
        redirect_to('/admin/selections');
    }

    /* ---------- Suspension d'un projet (réservée à l'administrateur) ---------- */

    public function suspendProject(string $id): void
    {
        $this->requireRole('admin');
        $p = Db::one('SELECT p.*, r.name FROM projects p JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id) WHERE p.id = ?', [(int) $id]);
        if ($p === null) {
            throw new HttpException(404);
        }
        $reason = trim(mb_substr((string) ($_POST['reason'] ?? ''), 0, 255));
        $back = preg_match('#^/(moderation/|admin/projets)[a-z0-9/?=&_%.-]*$#i', (string) ($_POST['back'] ?? '')) ? (string) $_POST['back'] : '/moderation/signalements';
        if (mb_strlen($reason) < 5) {
            flash('error', t('mod.err.note'));
            redirect_to($back);
        }
        Db::run('UPDATE projects SET is_suspended = 1, suspended_reason = ? WHERE id = ?', [$reason, $p['id']]);
        Audit::log('project.suspended', 'project', (int) $p['id'], ['name' => $p['name'], 'reason' => $reason]);
        \Pepite\Moderation::notify((int) $p['id'], 'suspend', $reason);
        flash('success', t('admin.project.suspended', ['name' => $p['name']]));
        redirect_to($back);
    }

    public function restoreProject(string $id): void
    {
        $this->requireRole('admin');
        $p = Db::one('SELECT p.*, r.name FROM projects p JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id) WHERE p.id = ?', [(int) $id]);
        if ($p === null) {
            throw new HttpException(404);
        }
        $back = preg_match('#^/(moderation/|admin/projets)[a-z0-9/?=&_%.-]*$#i', (string) ($_POST['back'] ?? '')) ? (string) $_POST['back'] : '/moderation/signalements';
        Db::run('UPDATE projects SET is_suspended = 0, suspended_reason = NULL WHERE id = ?', [$p['id']]);
        Audit::log('project.restored', 'project', (int) $p['id'], ['name' => $p['name']]);
        \Pepite\Moderation::notify((int) $p['id'], 'restore', '');
        flash('success', t('admin.project.restored', ['name' => $p['name']]));
        redirect_to($back);
    }
}
