<?php
declare(strict_types=1);

namespace Pepite;

final class I18n
{
    public const LANGS = [
        'fr' => ['name' => 'Français', 'dir' => 'ltr', 'locale' => 'fr_FR', 'short' => 'FR'],
        'ar' => ['name' => 'العربية', 'dir' => 'rtl', 'locale' => 'ar_DZ@numbers=latn', 'short' => 'ع'],
        'en' => ['name' => 'English', 'dir' => 'ltr', 'locale' => 'en_GB', 'short' => 'EN'],
    ];

    private static ?string $lang = null;
    private static array $strings = [];

    public static function set(string $lang): void
    {
        self::$lang = isset(self::LANGS[$lang]) ? $lang : 'fr';
    }

    public static function isSet(): bool
    {
        return self::$lang !== null;
    }

    public static function lang(): string
    {
        return self::$lang ?? 'fr';
    }

    public static function dir(): string
    {
        return self::LANGS[self::lang()]['dir'];
    }

    private static array $files = [];

    /** Textes livrés dans private/lang/{langue}.php, sans les modifications faites dans l'administration. */
    public static function fileStrings(string $lang): array
    {
        if (!isset(self::$files[$lang])) {
            $file = PRIVATE_DIR . '/lang/' . $lang . '.php';
            self::$files[$lang] = isset(self::LANGS[$lang]) && is_file($file) ? (require $file) : [];
        }
        return self::$files[$lang];
    }

    /** Textes modifiés dans Administration › Traductions (table translation_overrides). */
    public static function overrides(string $lang): array
    {
        try {
            return array_column(Db::all('SELECT tkey, value FROM translation_overrides WHERE lang = ?', [$lang]), 'value', 'tkey');
        } catch (\Throwable) {
            return []; // base non configurée ou migration 006 pas encore importée : textes d'origine
        }
    }

    private static function strings(string $lang): array
    {
        if (!isset(self::$strings[$lang])) {
            $base = self::fileStrings($lang);
            foreach (self::overrides($lang) as $k => $v) {
                // Seuls les textes simples existants sont remplaçables (les formes plurielles restent dans les fichiers).
                if (isset($base[$k]) && is_string($base[$k]) && $v !== '') {
                    $base[$k] = $v;
                }
            }
            self::$strings[$lang] = $base;
        }
        return self::$strings[$lang];
    }

    /** À appeler après une modification pour que la page suivante de la même requête voie le nouveau texte. */
    public static function forget(): void
    {
        self::$strings = [];
    }

    /** Translation with {placeholder} replacement; falls back to French, then to the key. */
    public static function t(string $key, array $vars = [], ?string $lang = null): string
    {
        $lang ??= self::lang();
        $s = self::strings($lang)[$key] ?? self::strings('fr')[$key] ?? $key;
        if (is_array($s)) {
            $s = $s['other'] ?? reset($s);
        }
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string) $v, $s);
        }
        return $s;
    }

    /** Plural forms: zero, one, two, few, many, other (Arabic uses all six). */
    public static function plural(string $key, int $n, array $vars = []): string
    {
        $forms = self::strings(self::lang())[$key] ?? self::strings('fr')[$key] ?? null;
        if (!is_array($forms)) {
            return self::t($key, ['n' => $n] + $vars);
        }
        $cat = self::pluralCategory($n);
        $s = $forms[$cat] ?? ($n === 0 && isset($forms['zero']) ? $forms['zero'] : null) ?? $forms['other'] ?? reset($forms);
        foreach (['n' => self::number($n)] + $vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string) $v, $s);
        }
        return $s;
    }

    private static function pluralCategory(int $n): string
    {
        return match (self::lang()) {
            'ar' => match (true) {
                $n === 0 => 'zero',
                $n === 1 => 'one',
                $n === 2 => 'two',
                $n % 100 >= 3 && $n % 100 <= 10 => 'few',
                $n % 100 >= 11 && $n % 100 <= 99 => 'many',
                default => 'other',
            },
            'fr' => $n === 0 ? 'zero' : ($n === 1 ? 'one' : 'other'),
            default => $n === 0 ? 'zero' : ($n === 1 ? 'one' : 'other'),
        };
    }

    public static function number(int|float $n, int $decimals = 0): string
    {
        $sep = self::lang() === 'en' ? ',' : "\u{202F}";
        $dec = self::lang() === 'en' ? '.' : ',';
        return number_format((float) $n, $decimals, $dec, $sep);
    }

    public static function date(?string $datetime, string $style = 'medium'): string
    {
        if ($datetime === null || $datetime === '') {
            return '—';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return '—';
        }
        if (class_exists(\IntlDateFormatter::class)) {
            $pattern = match ($style) {
                'short' => 'd MMM',
                'long' => 'EEEE d MMMM y',
                'datetime' => 'd MMM y, HH:mm',
                default => 'd MMMM y',
            };
            $f = new \IntlDateFormatter(self::LANGS[self::lang()]['locale'], \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, date_default_timezone_get(), null, $pattern);
            $out = $f->format($ts);
            if ($out !== false) {
                return $out;
            }
        }
        return $style === 'datetime' ? date('d/m/Y H:i', $ts) : date('d/m/Y', $ts);
    }

    /** Language for "/" : signed-in preference, then cookie, then browser, then default. */
    public static function detect(): string
    {
        $u = Auth::user();
        if ($u && isset(self::LANGS[$u['preferred_lang']])) {
            return $u['preferred_lang'];
        }
        $c = $_COOKIE['pepite_lang'] ?? '';
        if (isset(self::LANGS[$c])) {
            return $c;
        }
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        foreach (preg_split('/\s*,\s*/', $accept) ?: [] as $part) {
            $code = substr($part, 0, 2);
            if (isset(self::LANGS[$code])) {
                return $code;
            }
        }
        $d = (string) App::config('default_lang', 'fr');
        return isset(self::LANGS[$d]) ? $d : 'fr';
    }

    public static function rememberChoice(string $lang): void
    {
        if (($_COOKIE['pepite_lang'] ?? '') !== $lang && !headers_sent()) {
            setcookie('pepite_lang', $lang, [
                'expires' => time() + 365 * 86400,
                'path' => (App::basePath() ?: '') . '/',
                'secure' => App::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /** Same page in another language, keeping the query string (filters, page...). */
    public static function switchUrl(string $lang): string
    {
        return App::basePath() . '/' . $lang . (App::path() === '/' ? '/' : App::path()) . App::queryString();
    }
}
