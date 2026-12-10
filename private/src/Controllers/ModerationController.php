<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Auth;
use Pepite\Catalog;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\Moderation;
use Pepite\Projects;

/** Espace modération (modérateurs et administrateurs). Pas d'accès aux paiements, tarifs, réglages ni rôles. */
final class ModerationController extends Controller
{
    private function staff(): array
    {
        return $this->requireRole('moderator', 'admin');
    }

    public function home(): void
    {
        $u = $this->staff();
        $queue = Moderation::queue();
        $stats = [
            'reports' => (int) Db::value("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
            'today' => (int) Db::value("SELECT COUNT(*) FROM audit_log WHERE actor_id = ? AND action LIKE 'moderation.%' AND created_at >= CURDATE()", [$u['id']]),
        ];
        $this->space('moderation/home', ['queue' => $queue, 'stats' => $stats], t('space.mod.queue'), 'queue');
    }

    public function next(): void
    {
        $this->staff();
        $id = Moderation::nextRevisionId();
        if ($id === null) {
            flash('info', t('mod.queue.empty_flash'));
            redirect_to('/moderation');
        }
        redirect_to('/moderation/fiches/' . $id);
    }

    private function load(string $id): array
    {
        $rev = Projects::revision((int) $id);
        if ($rev === null) {
            throw new HttpException(404);
        }
        $project = Db::one(
            'SELECT p.*, u.display_name AS studio, u.email AS owner_email, u.created_at AS owner_since, u.status AS owner_status FROM projects p JOIN users u ON u.id = p.owner_id WHERE p.id = ?',
            [$rev['project_id']]
        );
        return [$rev, $project];
    }

    public function review(string $id): void
    {
        $this->staff();
        [$rev, $project] = $this->load($id);
        $live = $project['live_revision_id'] && (int) $project['live_revision_id'] !== (int) $rev['id'] ? Projects::revision((int) $project['live_revision_id']) : null;
        $history = Db::all(
            "SELECT a.action, a.details, a.created_at, u.display_name AS actor FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id
             WHERE a.target_type = 'project' AND a.target_id = ? AND (a.action LIKE 'moderation.%' OR a.action LIKE 'report.%' OR a.action IN ('project.submitted','project.suspended','project.restored'))
             ORDER BY a.id DESC LIMIT 15",
            [$project['id']]
        );
        $reports = Db::all("SELECT * FROM reports WHERE project_id = ? AND status IN ('open','forwarded') ORDER BY id DESC", [$project['id']]);
        $category = $rev['category_id'] ? Db::value('SELECT name_' . \Pepite\I18n::lang() . ' FROM categories WHERE id = ?', [$rev['category_id']]) : null;
        $this->space('moderation/review', [
            'rev' => $rev, 'project' => $project, 'live' => $live, 'diff' => Moderation::diff($rev, $live, $project),
            'history' => $history, 'reports' => $reports, 'category' => $category,
            'nextId' => Moderation::nextRevisionId(), 'problems' => Projects::submissionErrors($rev),
        ], t('mod.review.title', ['name' => $rev['name']]), 'queue');
    }

    public function preview(string $id): void
    {
        $this->staff();
        [$rev, $project] = $this->load($id);
        $p = Catalog::fromRevision($project, (int) $rev['id']);
        $this->view('public/project', ['p' => $p, 'similar' => [], 'isFav' => false, 'favIds' => [], 'preview' => true, 'previewBack' => '/moderation/fiches/' . $rev['id']], ['title' => t('dev.preview.title', ['name' => $p['name']])]);
    }

    public function decide(string $id): void
    {
        $u = $this->staff();
        $in = $this->input();
        $err = Moderation::decide((int) $id, (string) ($in['decision'] ?? ''), (string) ($in['note'] ?? ''), (string) ($in['reason'] ?? ''), $u);
        if ($err !== null) {
            if ($err === 'mod.err.already') {
                flash('error', t($err));
                redirect_to('/moderation');
            }
            back_with($in, ['note' => ['key' => $err]], '/moderation/fiches/' . (int) $id);
        }
        $name = (string) Db::value('SELECT name FROM project_revisions WHERE id = ?', [(int) $id]);
        flash('success', t('mod.done.' . $in['decision'], ['name' => $name]));
        $next = Moderation::nextRevisionId();
        redirect_to($next ? '/moderation/fiches/' . $next : '/moderation');
    }

    public function reports(): void
    {
        $u = $this->staff();
        $tab = in_array($_GET['statut'] ?? '', ['open', 'forwarded', 'closed'], true) ? $_GET['statut'] : 'open';
        $where = match ($tab) {
            'forwarded' => "r.status = 'forwarded'",
            'closed' => "r.status IN ('dismissed','resolved')",
            default => "r.status = 'open'",
        };
        $rows = Db::all(
            "SELECT r.*, p.slug, p.is_suspended, p.live_revision_id, rv.name, ru.display_name AS reporter, hu.display_name AS handler,
                    (SELECT COUNT(*) FROM reports r2 WHERE r2.project_id = r.project_id AND r2.status IN ('open','forwarded')) AS open_count
             FROM reports r JOIN projects p ON p.id = r.project_id
             JOIN project_revisions rv ON rv.id = COALESCE(p.live_revision_id, p.current_revision_id)
             LEFT JOIN users ru ON ru.id = r.reporter_id LEFT JOIN users hu ON hu.id = r.handled_by
             WHERE {$where} ORDER BY r.id " . ($tab === 'closed' ? 'DESC LIMIT 100' : 'ASC')
        );
        $counts = array_column(Db::all("SELECT status, COUNT(*) n FROM reports GROUP BY status"), 'n', 'status');
        $this->space('moderation/reports', ['rows' => $rows, 'tab' => $tab, 'counts' => $counts, 'isAdmin' => $u['role'] === 'admin'], t('menu.reports'), 'reports');
    }

    public function handleReport(string $id): void
    {
        $u = $this->staff();
        $in = $this->input();
        $err = Moderation::handleReport((int) $id, (string) ($in['action'] ?? ''), (string) ($in['note'] ?? ''), $u);
        $tab = in_array($in['tab'] ?? '', ['open', 'forwarded'], true) ? $in['tab'] : 'open';
        if ($err !== null) {
            flash('error', t($err));
        } else {
            flash('success', t('mod.report.done.' . $in['action']));
        }
        redirect_to('/moderation/signalements', ['statut' => $tab]);
    }

    public function history(): void
    {
        $u = $this->staff();
        $isAdmin = $u['role'] === 'admin';
        $mine = !$isAdmin || ($_GET['qui'] ?? '') === 'moi';
        $type = in_array($_GET['type'] ?? '', ['approve', 'changes', 'reject'], true) ? $_GET['type'] : '';
        $where = "a.action LIKE 'moderation.%'";
        $params = [];
        if ($mine) {
            $where .= ' AND a.actor_id = ?';
            $params[] = $u['id'];
        }
        if ($type !== '') {
            $where .= ' AND a.action = ?';
            $params[] = 'moderation.' . $type;
        }
        $rows = Db::all(
            "SELECT a.*, u.display_name AS actor, p.slug, p.live_revision_id FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id
             LEFT JOIN projects p ON p.id = a.target_id WHERE {$where} ORDER BY a.id DESC LIMIT 200",
            $params
        );
        $this->space('moderation/history', ['rows' => $rows, 'mine' => $mine, 'type' => $type, 'isAdmin' => $isAdmin], t('menu.history'), 'history');
    }
}
