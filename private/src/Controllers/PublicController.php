<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\App;
use Pepite\Auth;
use Pepite\Catalog;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\I18n;
use Pepite\Stats;
use Pepite\Throttle;
use Pepite\Validator;

final class PublicController extends Controller
{
    private function categories(): array
    {
        $col = 'name_' . I18n::lang();
        $counts = Catalog::categoryCounts();
        $rows = Db::all("SELECT id, slug, icon, {$col} AS name FROM categories WHERE is_active = 1 ORDER BY sort_order, id");
        foreach ($rows as &$r) {
            $r['count'] = (int) ($counts[$r['id']] ?? 0);
        }
        return $rows;
    }

    public function home(): void
    {
        $this->view('public/home', [
            'categories' => $this->categories(),
            'editorial' => Catalog::editorial(),
            'sponsored' => \Pepite\Boost::live('home', null, 8),
            'latest' => Catalog::latest(8),
            'favIds' => $this->favIds(),
        ], ['title' => t('home.meta_title'), 'active' => 'home']);
    }

    /** Lit les filtres de l'URL (combinables) et les normalise. */
    private function filters(): array
    {
        $arr = static fn($v) => is_array($v) ? array_values(array_filter(array_map('strval', $v))) : (is_string($v) && $v !== '' ? [$v] : []);
        $f = [
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
            'cat' => preg_match('/^[a-z0-9-]{1,60}$/', (string) ($_GET['cat'] ?? '')) ? (string) $_GET['cat'] : '',
            'platform' => array_values(array_intersect($arr($_GET['plateforme'] ?? []), Catalog::PLATFORMS)),
            'lang' => array_values(array_intersect($arr($_GET['langue'] ?? []), Catalog::PRODUCT_LANGS)),
            'price' => in_array($_GET['prix'] ?? '', ['free', 'paid'], true) ? $_GET['prix'] : '',
            'sort' => in_array($_GET['tri'] ?? '', ['recent', 'popular'], true) ? $_GET['tri'] : '',
        ];
        return $f;
    }

    public function catalogue(): void
    {
        $f = $this->filters();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $res = Catalog::search($f, $page);
        // Emplacements payants : tête de catégorie si une catégorie est choisie, sinon haut du catalogue (page 1).
        $sponsored = $page === 1 ? \Pepite\Boost::live($f['cat'] !== '' ? 'category' : 'catalogue', $f['cat'] !== '' ? $f['cat'] : null, 3) : [];
        $this->view('public/catalogue', [
            'f' => $f,
            'page' => $page,
            'pages' => max(1, (int) ceil($res['total'] / Catalog::PER_PAGE)),
            'items' => $res['items'],
            'total' => $res['total'],
            'sponsored' => $sponsored,
            'categories' => $this->categories(),
            'langs' => Catalog::availableLangs(),
            'favIds' => $this->favIds(),
        ], ['title' => $f['q'] !== '' ? t('catalogue.title_q', ['q' => $f['q']]) : t('catalogue.title'), 'active' => 'catalogue']);
    }

    public function category(string $slug): void
    {
        App::redirect(lurl('/catalogue', ['cat' => $slug]), 301);
    }

    public function project(string $slug): void
    {
        $p = Catalog::find($slug);
        if ($p === null) {
            throw new HttpException(404);
        }
        Stats::countView($p);
        $tagline = Catalog::textFor($p, 'tagline');
        $this->view('public/project', [
            'p' => $p,
            'similar' => Catalog::similar($p, 3),
            'isFav' => in_array((int) $p['id'], $this->favIds(), true),
            'favIds' => $this->favIds(),
        ], ['title' => $p['name'] . ' · ' . $tagline['text'], 'description' => $tagline['text']]);
    }

    public function studio(string $slug): void
    {
        $s = Db::one(
            "SELECT sp.*, u.id AS uid, u.display_name, u.created_at FROM studio_profiles sp JOIN users u ON u.id = sp.user_id
             WHERE sp.slug = ? AND u.status = 'active'",
            [$slug]
        );
        if ($s === null) {
            throw new HttpException(404);
        }
        $this->view('public/studio', ['s' => $s, 'items' => Catalog::byOwner((int) $s['uid']), 'favIds' => $this->favIds()], ['title' => $s['display_name']]);
    }

    /** Clic sortant compté, puis redirection vers l'URL officielle enregistrée (jamais une URL fournie par la requête). */
    public function out(string $id, string $target): void
    {
        $row = Db::one(
            "SELECT p.id, r.website_url, r.android_url, r.ios_url FROM projects p
             JOIN project_revisions r ON r.id = p.live_revision_id
             JOIN users u ON u.id = p.owner_id AND u.status = 'active'
             WHERE p.id = ? AND p.is_suspended = 0",
            [(int) $id]
        );
        $col = ['web' => 'website_url', 'android' => 'android_url', 'ios' => 'ios_url'][$target] ?? null;
        $url = $row && $col ? (string) $row[$col] : '';
        if ($url === '' || !preg_match('#^https://#i', $url)) {
            throw new HttpException(404);
        }
        if (!Stats::isBot()) {
            Stats::hit((int) $row['id'], 'clicks_' . $target);
        }
        header('Cache-Control: no-store');
        header('Referrer-Policy: origin');
        App::redirect($url, 302);
    }

    public function report(string $slug): void
    {
        $p = Catalog::find($slug);
        if ($p === null) {
            throw new HttpException(404);
        }
        $in = $this->input();
        $v = (new Validator($in))->in('reason', ['broken_link', 'misleading', 'inappropriate', 'other'])->between('message', 0, 1000);
        if (($in['reason'] ?? '') === 'other') {
            $v->required('message');
        }
        if ($v->fails()) {
            back_with($in + ['_report' => '1'], $v->errors(), '/projet/' . $slug);
        }
        $ip = App::clientIp();
        if (Throttle::tooMany('report', $ip, 5, 3600)) {
            flash('error', t('auth.error.throttled'));
            redirect_to('/projet/' . $slug);
        }
        Throttle::hit('report', $ip);
        Db::run(
            'INSERT INTO reports (project_id, reporter_id, reason, message, ip) VALUES (?, ?, ?, ?, ?)',
            [$p['id'], Auth::id(), $in['reason'], trim($in['message'] ?? '') ?: null, $ip]
        );
        flash('success', t('project.report.sent'));
        redirect_to('/projet/' . $slug);
    }

    private function favIds(): array
    {
        if (!Auth::is('client', 'developer')) {
            return [];
        }
        return array_map('intval', array_column(Db::all('SELECT project_id FROM favorites WHERE user_id = ?', [Auth::id()]), 'project_id'));
    }

    public function sponsored(): void
    {
        $this->view('public/page', ['page' => 'sponsored'], ['title' => t('page.sponsored.title')]);
    }

    public function contact(): void
    {
        $this->view('public/page', ['page' => 'contact'], ['title' => t('page.contact.title')]);
    }

    public function legal(): void
    {
        $this->view('public/page', ['page' => 'legal'], ['title' => t('page.legal.title')]);
    }

    public function privacy(): void
    {
        $this->view('public/page', ['page' => 'privacy'], ['title' => t('page.privacy.title')]);
    }
}
