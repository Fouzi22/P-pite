<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\App;
use Pepite\Audit;
use Pepite\Auth;
use Pepite\Catalog;
use Pepite\Boost;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\I18n;
use Pepite\Projects;
use Pepite\Uploads;

/** Espace développeur : uniquement ses propres projets, commandes et statistiques. */
final class DevController extends Controller
{
    private function me(): array
    {
        return $this->requireRole('developer');
    }

    /** Projet du développeur connecté, sinon 404 (on ne révèle pas l'existence des fiches des autres). */
    private function own(string $id): array
    {
        $p = Projects::forOwner((int) $id, (int) $this->me()['id']);
        if ($p === null) {
            throw new HttpException(404);
        }
        return $p;
    }

    private function categories(): array
    {
        return Db::all('SELECT id, slug, icon, name_' . I18n::lang() . ' AS name FROM categories WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function home(): void
    {
        $u = $this->me();
        $rows = Db::all(
            "SELECT p.*, r.status, r.name, r.logo_path, r.decision_note, r.submitted_at, r.decided_at,
                    (SELECT COALESCE(SUM(views),0) FROM project_stats_daily s WHERE s.project_id = p.id AND s.day > CURDATE() - INTERVAL 30 DAY) AS v30,
                    (SELECT COALESCE(SUM(favorites),0) FROM project_stats_daily s WHERE s.project_id = p.id AND s.day > CURDATE() - INTERVAL 30 DAY) AS f30,
                    (SELECT COALESCE(SUM(clicks_web + clicks_android + clicks_ios),0) FROM project_stats_daily s WHERE s.project_id = p.id AND s.day > CURDATE() - INTERVAL 30 DAY) AS c30
             FROM projects p JOIN project_revisions r ON r.id = p.current_revision_id
             WHERE p.owner_id = ? ORDER BY p.updated_at DESC",
            [$u['id']]
        );
        foreach ($rows as &$r) {
            $r['state'] = Projects::devState($r, ['id' => $r['current_revision_id'], 'status' => $r['status']]);
        }
        unset($r);
        // Les corrections demandées passent toujours en premier.
        usort($rows, static fn($a, $b) => (int) ($b['state']['key'] === 'changes_requested') <=> (int) ($a['state']['key'] === 'changes_requested'));
        $studio = Db::one('SELECT slug FROM studio_profiles WHERE user_id = ?', [$u['id']]);
        // Campagnes Boost en cours ou terminées depuis moins de 30 jours, et commandes à payer.
        Boost::sweep();
        $campaigns = Db::all(
            "SELECT o.reference, o.status, o.placement, o.offer_name_fr, o.offer_name_ar, o.offer_name_en, o.price_da, o.expires_at,
                    c.starts_at, c.ends_at, c.cancelled_at, r.name, r.logo_path, p.accent_color
             FROM boost_orders o JOIN projects p ON p.id = o.project_id JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
             LEFT JOIN campaigns c ON c.order_id = o.id
             WHERE o.developer_id = ? AND (o.status = 'awaiting_payment' OR (o.status = 'paid' AND COALESCE(c.cancelled_at, c.ends_at) > NOW() - INTERVAL 30 DAY))
             ORDER BY o.status = 'awaiting_payment' DESC, c.ends_at DESC LIMIT 6",
            [$u['id']]
        );
        $this->space('dev/home', ['rows' => $rows, 'studio' => $studio, 'campaigns' => $campaigns], t('space.dev.dashboard'), 'dashboard');
    }

    public function newForm(): void
    {
        $this->me();
        $rev = ['id' => 0, 'status' => 'draft', 'name' => '', 'category_id' => null, 'sector' => '', 'keywords' => '', 'is_free' => 1,
            'original_lang' => in_array(I18n::lang(), Projects::LISTING_LANGS, true) ? I18n::lang() : 'fr', 'product_langs' => I18n::lang(),
            'website_url' => '', 'android_url' => '', 'ios_url' => '', 'logo_path' => null, 'cover_path' => null,
            'draft_color' => '#405BD5', 'texts' => [], 'images' => []];
        $this->space('dev/form', ['project' => null, 'rev' => $rev, 'state' => ['key' => 'draft', 'live' => false], 'categories' => $this->categories()], t('dev.new.title'), 'new_project');
    }

    public function create(): void
    {
        $u = $this->me();
        $name = trim((string) ($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            back_with($_POST, ['name' => ['key' => 'val.min', 'vars' => ['n' => 2]]], '/dev/projets/nouveau');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM projects WHERE owner_id = ? AND live_revision_id IS NULL', [$u['id']]) >= 20) {
            flash('error', t('dev.err.too_many_drafts'));
            redirect_to('/dev');
        }
        $pid = Projects::create($u, $name);
        Audit::log('project.created', 'project', $pid, ['name' => $name]);
        $this->persist(Projects::forOwner($pid, (int) $u['id']));
    }

    public function editForm(string $id): void
    {
        $p = $this->own($id);
        $rev = Projects::revision((int) $p['current_revision_id']);
        $state = Projects::devState($p, $rev);
        $rev['draft_color'] = $rev['draft_color'] ?: $p['accent_color'];
        $this->space('dev/form', ['project' => $p, 'rev' => $rev, 'state' => $state, 'categories' => $this->categories()], $rev['name'], 'dashboard');
    }

    public function save(string $id): void
    {
        $p = $this->own($id);
        $state = Projects::devState($p, Db::one('SELECT id, status FROM project_revisions WHERE id = ?', [$p['current_revision_id']]));
        if ($state['key'] === 'suspended' || $state['key'] === 'pending') {
            flash('error', t($state['key'] === 'pending' ? 'dev.err.pending_locked' : 'dev.err.suspended'));
            redirect_to('/dev/projets/' . $p['id'] . '/modifier');
        }
        $this->persist($p);
    }

    /** Enregistre le formulaire dans la version de travail, puis brouillon, aperçu ou soumission. */
    private function persist(array $p): never
    {
        $uid = (int) Auth::id();
        $rid = Projects::workingRevision($p, $uid);
        $in = $_POST;
        $s = static fn(string $k, int $max) => mb_substr(trim(is_string($in[$k] ?? null) ? $in[$k] : ''), 0, $max);

        $catId = (int) ($in['category_id'] ?? 0);
        if (!Db::value('SELECT 1 FROM categories WHERE id = ? AND is_active = 1', [$catId])) {
            $catId = 0;
        }
        $orig = in_array($in['original_lang'] ?? '', Projects::LISTING_LANGS, true) ? $in['original_lang'] : 'fr';
        $plangs = array_values(array_intersect(is_array($in['product_langs'] ?? null) ? $in['product_langs'] : [], Catalog::PRODUCT_LANGS));
        $keywords = implode(', ', array_slice(array_filter(array_map(static fn($k) => mb_substr(trim($k), 0, 40), explode(',', $s('keywords', 400)))), 0, 10));
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($in['accent_color'] ?? '')) ? strtoupper($in['accent_color']) : '#405BD5';
        $name = $s('name', 80) ?: Db::value('SELECT name FROM project_revisions WHERE id = ?', [$rid]);

        Db::run(
            'UPDATE project_revisions SET name = ?, category_id = ?, sector = ?, keywords = ?, is_free = ?, original_lang = ?, product_langs = ?,
                website_url = ?, android_url = ?, ios_url = ? WHERE id = ?',
            [$name, $catId ?: null, $s('sector', 80), $keywords, ($in['is_free'] ?? '1') === '0' ? 0 : 1, $orig, implode(',', $plangs),
             $s('website_url', 500) ?: null, $s('android_url', 500) ?: null, $s('ios_url', 500) ?: null, $rid]
        );
        Db::run('INSERT INTO project_revision_extras (revision_id, accent_color) VALUES (?, ?) ON DUPLICATE KEY UPDATE accent_color = VALUES(accent_color)', [$rid, $color]);

        foreach (Projects::LISTING_LANGS as $l) {
            $tag = $s('tagline_' . $l, 160);
            $desc = $s('description_' . $l, 5000);
            $feat = implode("\n", array_slice(array_filter(array_map(static fn($x) => mb_substr(trim($x), 0, 120), preg_split('/\R/', $s('features_' . $l, 2000)) ?: [])), 0, 10));
            if ($tag === '' && $desc === '' && $feat === '') {
                Db::run('DELETE FROM project_revision_texts WHERE revision_id = ? AND lang = ?', [$rid, $l]);
                continue;
            }
            Db::run(
                'INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE tagline = VALUES(tagline), description = VALUES(description), features = VALUES(features)',
                [$rid, $l, $tag, $desc, $feat]
            );
        }

        $this->handleImages($p, $rid, $in);
        Db::run('UPDATE projects SET updated_at = NOW() WHERE id = ?', [$p['id']]);

        $action = (string) ($in['action'] ?? 'draft');
        if ($action === 'preview') {
            redirect_to('/dev/projets/' . $p['id'] . '/apercu');
        }
        if ($action === 'submit') {
            $errors = Projects::submissionErrors(Projects::revision($rid));
            if ($errors) {
                back_with([], $errors, '/dev/projets/' . $p['id'] . '/modifier');
            }
            Projects::submit($rid);
            Audit::log('project.submitted', 'project', (int) $p['id'], ['name' => $name]);
            flash('success', t($p['live_revision_id'] ? 'dev.flash.submitted_edit' : 'dev.flash.submitted', ['name' => $name]));
            redirect_to('/dev');
        }
        if (!str_starts_with($action, 'img_')) {
            flash('success', t('dev.flash.saved'));
        }
        App::redirect(lurl('/dev/projets/' . $p['id'] . '/modifier') . (str_starts_with($action, 'img_') ? '#visuels' : ''));
    }

    private function handleImages(array $p, int $rid, array $in): void
    {
        $rev = Db::one('SELECT logo_path, cover_path FROM project_revisions WHERE id = ?', [$rid]);
        $err = static function (array $res, string $what): void {
            flash('error', t('upload.prefix', ['what' => t('dev.img.' . $what)]) . ' ' . t($res['error'], $res['vars'] ?? []));
        };
        foreach (Uploads::files('logo') as $f) {
            $res = Uploads::image($f, 'logo', (int) $p['id']);
            if (!$res['ok']) {
                $err($res, 'logo');
                continue;
            }
            Db::run('UPDATE project_revisions SET logo_path = ? WHERE id = ?', [$res['path'], $rid]);
            Uploads::deleteIfUnused($rev['logo_path']);
        }
        if (!empty($in['remove_cover']) && $rev['cover_path']) {
            Db::run('UPDATE project_revisions SET cover_path = NULL WHERE id = ?', [$rid]);
            Uploads::deleteIfUnused($rev['cover_path']);
        }
        foreach (Uploads::files('cover') as $f) {
            $res = Uploads::image($f, 'cover', (int) $p['id']);
            if (!$res['ok']) {
                $err($res, 'cover');
                continue;
            }
            $old = Db::value('SELECT cover_path FROM project_revisions WHERE id = ?', [$rid]);
            Db::run('UPDATE project_revisions SET cover_path = ? WHERE id = ?', [$res['path'], $rid]);
            Uploads::deleteIfUnused($old);
        }
        // Suppression : uniquement des captures de cette version (jamais celles de la version en ligne).
        // Les numéros viennent de la version affichée (éventuellement la version en ligne) : correspondance par fichier.
        $pathOf = static fn(int $imgId) => Db::value(
            'SELECT i.path FROM project_images i JOIN project_revisions r ON r.id = i.revision_id WHERE i.id = ? AND r.project_id = ?',
            [$imgId, $p['id']]
        );
        foreach (array_map('intval', is_array($in['remove_img'] ?? null) ? $in['remove_img'] : []) as $imgId) {
            $path = $pathOf($imgId);
            if ($path) {
                Db::run('DELETE FROM project_images WHERE revision_id = ? AND path = ?', [$rid, $path]);
                Uploads::deleteIfUnused($path);
            }
        }
        $count = (int) Db::value('SELECT COUNT(*) FROM project_images WHERE revision_id = ?', [$rid]);
        $sort = (int) Db::value('SELECT COALESCE(MAX(sort_order), 0) FROM project_images WHERE revision_id = ?', [$rid]);
        foreach (Uploads::files('shots') as $f) {
            if ($count >= Projects::MAX_SHOTS) {
                flash('error', t('dev.err.max_shots', ['n' => Projects::MAX_SHOTS]));
                break;
            }
            $res = Uploads::image($f, 'shot', (int) $p['id']);
            if (!$res['ok']) {
                $err($res, 'shot');
                continue;
            }
            Db::insert('INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (?, ?, ?, ?, ?)', [$rid, $res['path'], $res['width'], $res['height'], ++$sort]);
            $count++;
        }
        // Réordonner : les boutons ↑ ↓ portent le numéro de l'image (copiée dans la version de travail).
        $action = (string) ($in['action'] ?? '');
        if (preg_match('/^img_(up|down)_(\d+)$/', $action, $m)) {
            $origPath = $pathOf((int) $m[2]);
            $rows = Db::all('SELECT id, path FROM project_images WHERE revision_id = ? ORDER BY sort_order, id', [$rid]);
            $ids = array_map('intval', array_column($rows, 'id'));
            $paths = array_column($rows, 'path');
            $i = $origPath ? array_search($origPath, $paths, true) : false;
            $j = $i === false ? false : ($m[1] === 'up' ? $i - 1 : $i + 1);
            if ($i !== false && isset($ids[$j])) {
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            }
            foreach ($ids as $k => $imgId) {
                Db::run('UPDATE project_images SET sort_order = ? WHERE id = ?', [$k + 1, $imgId]);
            }
        }
    }

    public function preview(string $id): void
    {
        $p = $this->own($id);
        $item = Catalog::fromRevision($p, (int) $p['current_revision_id']);
        $this->view('public/project', ['p' => $item, 'similar' => [], 'isFav' => false, 'favIds' => [], 'preview' => true], ['title' => t('dev.preview.title', ['name' => $item['name']])]);
    }

    public function withdraw(string $id): void
    {
        $p = $this->own($id);
        Projects::withdraw((int) $p['current_revision_id']);
        Audit::log('project.withdrawn', 'project', (int) $p['id']);
        flash('success', t('dev.flash.withdrawn'));
        redirect_to('/dev/projets/' . $p['id'] . '/modifier');
    }

    public function delete(string $id): void
    {
        $p = $this->own($id);
        $name = (string) Db::value('SELECT name FROM project_revisions WHERE id = ?', [$p['current_revision_id']]);
        if (!Projects::deleteDraftProject($p)) {
            flash('error', t('dev.err.delete_live'));
            redirect_to('/dev');
        }
        Audit::log('project.deleted', 'project', (int) $p['id'], ['name' => $name]);
        flash('success', t('dev.flash.deleted', ['name' => $name]));
        redirect_to('/dev');
    }

    public function stats(string $id): void
    {
        $p = $this->own($id);
        $name = (string) Db::value('SELECT name FROM project_revisions WHERE id = ?', [$p['current_revision_id']]);
        $this->space('dev/stats', ['p' => $p, 'name' => $name, 'days' => Projects::stats((int) $p['id'], 30)], t('dev.stats.title', ['name' => $name]), 'stats');
    }

    public function statsAll(): void
    {
        $u = $this->me();
        $rows = Db::all(
            "SELECT p.id, p.live_revision_id, r.name, COALESCE(SUM(s.views),0) views, COALESCE(SUM(s.favorites),0) favorites,
                    COALESCE(SUM(s.clicks_web),0) web, COALESCE(SUM(s.clicks_android),0) android, COALESCE(SUM(s.clicks_ios),0) ios
             FROM projects p JOIN project_revisions r ON r.id = p.current_revision_id
             LEFT JOIN project_stats_daily s ON s.project_id = p.id AND s.day > CURDATE() - INTERVAL 30 DAY
             WHERE p.owner_id = ? GROUP BY p.id, p.live_revision_id, r.name ORDER BY views DESC",
            [$u['id']]
        );
        $this->space('dev/stats-all', ['rows' => $rows], t('menu.stats'), 'stats');
    }

    public function studio(): void
    {
        $u = $this->me();
        Projects::ensureStudio($u);
        $s = Db::one('SELECT * FROM studio_profiles WHERE user_id = ?', [$u['id']]);
        $this->space('dev/studio', ['s' => $s], t('dev.studio.title'), 'studio');
    }

    public function saveStudio(): void
    {
        $u = $this->me();
        Projects::ensureStudio($u);
        $in = $this->input();
        $errors = [];
        $bio = mb_substr(trim($in['bio'] ?? ''), 0, 500);
        $site = trim($in['website_url'] ?? '');
        if ($site !== '' && !Projects::validLink('web', $site)) {
            $errors['website_url'] = ['key' => 'dev.err.link.web'];
        }
        if ($errors) {
            back_with($in, $errors, '/dev/studio');
        }
        Db::run('UPDATE studio_profiles SET bio = ?, bio_lang = ?, website_url = ? WHERE user_id = ?', [
            $bio ?: null, in_array($in['bio_lang'] ?? '', Projects::LISTING_LANGS, true) ? $in['bio_lang'] : 'fr', $site ?: null, $u['id'],
        ]);
        flash('success', t('dev.studio.saved'));
        redirect_to('/dev/studio');
    }
}
