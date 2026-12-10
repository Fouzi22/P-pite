<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Audit;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\I18n;

/**
 * Textes de l'interface en FR / AR / EN. Les fichiers private/lang/*.php restent la référence ;
 * une modification est enregistrée en base et peut être annulée à tout moment.
 */
final class AdminTranslationController extends Controller
{
    private const PER_PAGE = 40;
    private const LANGS = ['fr', 'ar', 'en'];

    private function admin(): array
    {
        return $this->requireRole('admin');
    }

    /** Variables {nom} d'un texte, triées. */
    private static function vars(string $s): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $s, $m);
        $v = array_unique($m[1]);
        sort($v);
        return $v;
    }

    private static function display(mixed $v): string
    {
        if (is_array($v)) {
            return implode(' · ', array_map(static fn($k, $x) => $k . ' : ' . $x, array_keys($v), $v));
        }
        return (string) $v;
    }

    /** État de chaque clé : texte effectif, modifié ou non, manquant ou non, par langue. */
    private function table(): array
    {
        $files = $over = [];
        foreach (self::LANGS as $l) {
            $files[$l] = I18n::fileStrings($l);
            $over[$l] = I18n::overrides($l);
        }
        $keys = array_keys($files['fr'] + $files['ar'] + $files['en']);
        sort($keys);
        $rows = [];
        foreach ($keys as $k) {
            $r = ['key' => $k, 'section' => strstr($k, '.', true) ?: $k, 'plural' => false, 'missing' => [], 'edited' => []];
            foreach (self::LANGS as $l) {
                $f = $files[$l][$k] ?? null;
                if (is_array($f)) {
                    $r['plural'] = true;
                }
                $o = is_string($f) && isset($over[$l][$k]) && $over[$l][$k] !== '' ? $over[$l][$k] : null;
                $r[$l] = $o ?? ($f === null ? '' : self::display($f));
                if ($o !== null) {
                    $r['edited'][] = $l;
                }
                if ($f === null || $f === '' || $f === []) {
                    $r['missing'][] = $l;
                }
            }
            $rows[] = $r;
        }
        return $rows;
    }

    public function index(): void
    {
        $this->admin();
        $q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100));
        $section = preg_match('/^[a-z_]{1,40}$/', (string) ($_GET['section'] ?? '')) ? $_GET['section'] : '';
        $filter = in_array($_GET['filtre'] ?? '', ['manquants', 'modifies'], true) ? $_GET['filtre'] : '';
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $all = $this->table();
        $sections = array_count_values(array_column($all, 'section'));
        ksort($sections);
        $stats = ['total' => count($all), 'missing' => 0, 'edited' => 0];
        foreach ($all as $r) {
            $stats['missing'] += $r['missing'] ? 1 : 0;
            $stats['edited'] += $r['edited'] ? 1 : 0;
        }
        $rows = array_values(array_filter($all, static function (array $r) use ($q, $section, $filter): bool {
            if ($section !== '' && $r['section'] !== $section) {
                return false;
            }
            if ($filter === 'manquants' && !$r['missing']) {
                return false;
            }
            if ($filter === 'modifies' && !$r['edited']) {
                return false;
            }
            if ($q !== '') {
                $hay = $r['key'] . "\n" . $r['fr'] . "\n" . $r['ar'] . "\n" . $r['en'];
                return mb_stripos($hay, $q) !== false;
            }
            return true;
        }));
        $total = count($rows);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $this->space('admin/translations', [
            'rows' => array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE), 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => ['q' => $q, 'section' => $section, 'filtre' => $filter], 'sections' => $sections, 'stats' => $stats,
        ], t('menu.translations'), 'translations');
    }

    private function editable(string $key): array
    {
        $fr = I18n::fileStrings('fr');
        if (!preg_match('/^[a-z0-9_.]{1,120}$/', $key) || !array_key_exists($key, $fr)) {
            throw new HttpException(404);
        }
        $files = [];
        foreach (self::LANGS as $l) {
            $files[$l] = I18n::fileStrings($l)[$key] ?? '';
        }
        return $files;
    }

    public function edit(): void
    {
        $this->admin();
        $key = (string) ($_GET['cle'] ?? '');
        $files = $this->editable($key);
        $over = [];
        foreach (self::LANGS as $l) {
            $over[$l] = I18n::overrides($l)[$key] ?? null;
        }
        $history = Db::all(
            "SELECT a.created_at, a.details, u.display_name AS actor FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id
             WHERE a.action = 'translation.updated' AND a.details LIKE ? ORDER BY a.id DESC LIMIT 10",
            ['%' . addcslashes(json_encode($key), '%_\\') . '%']
        );
        $this->space('admin/translation', [
            'key' => $key, 'files' => $files, 'over' => $over, 'plural' => is_array($files['fr']) || is_array($files['ar']) || is_array($files['en']),
            'vars' => is_string($files['fr']) ? self::vars($files['fr']) : [], 'history' => $history, 'back' => (string) ($_GET['retour'] ?? ''),
        ], t('menu.translations'), 'translations');
    }

    public function save(): void
    {
        $admin = $this->admin();
        $in = $this->input();
        $key = (string) ($in['cle'] ?? '');
        $files = $this->editable($key);
        $back = '/admin/traductions/modifier?cle=' . rawurlencode($key);
        if (is_array($files['fr']) || is_array($files['ar']) || is_array($files['en'])) {
            flash('error', t('admin.tr.err.plural'));
            redirect_to($back);
        }
        $expected = self::vars((string) $files['fr']);
        $errors = [];
        $changed = [];
        foreach (self::LANGS as $l) {
            $v = str_replace("\r\n", "\n", trim($in['value_' . $l] ?? ''));
            if (!empty($in['reset_' . $l]) || $v === '' || $v === (string) $files[$l]) {
                $v = null; // retour au texte d'origine
            } elseif (mb_strlen($v) > 5000) {
                $errors['value_' . $l] = ['key' => 'val.max', 'vars' => ['max' => 5000]];
            } elseif (self::vars($v) !== $expected) {
                $errors['value_' . $l] = ['key' => 'admin.tr.err.vars', 'vars' => ['vars' => $expected ? '{' . implode('}, {', $expected) . '}' : '—']];
            }
            $changed[$l] = $v;
        }
        if ($errors) {
            back_with($in, $errors, $back);
        }
        if (in_array('006_lot6_traductions', Db::missingMigrations(), true)) {
            flash('error', t('admin.migrations_missing', ['files' => '006_lot6_traductions.sql']));
            redirect_to($back);
        }
        $langs = [];
        Db::tx(static function () use ($changed, $key, $admin, &$langs) {
            foreach ($changed as $l => $v) {
                $cur = Db::value('SELECT value FROM translation_overrides WHERE lang = ? AND tkey = ?', [$l, $key]);
                if ($v === null) {
                    if ($cur !== null) {
                        Db::run('DELETE FROM translation_overrides WHERE lang = ? AND tkey = ?', [$l, $key]);
                        $langs[] = $l;
                    }
                } elseif ($cur !== $v) {
                    Db::run(
                        'INSERT INTO translation_overrides (lang, tkey, value, updated_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by)',
                        [$l, $key, $v, $admin['id']]
                    );
                    $langs[] = $l;
                }
            }
        });
        if ($langs) {
            Audit::log('translation.updated', 'translation', null, ['key' => $key, 'langs' => $langs]);
            I18n::forget();
        }
        flash('success', t($langs ? 'admin.tr.saved' : 'admin.tr.unchanged'));
        redirect_to($back);
    }
}
