<?php
declare(strict_types=1);

use Pepite\App;
use Pepite\Auth;
use Pepite\Csrf;
use Pepite\I18n;

/** HTML escaping for every value printed in a view. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key, array $vars = []): string
{
    return I18n::t($key, $vars);
}

function tp(string $key, int $n, array $vars = []): string
{
    return I18n::plural($key, $n, $vars);
}

/** URL in the current (or given) language: lurl('/connexion') → /fr/connexion */
function lurl(string $path = '/', array $query = [], ?string $lang = null): string
{
    $lang ??= I18n::lang();
    $path = '/' . ltrim($path, '/');
    $url = '/' . $lang . ($path === '/' ? '/' : $path);
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    return $url;
}

/** Same as lurl() with the installation sub-folder, for links in views. */
function href(string $path = '/', array $query = [], ?string $lang = null): string
{
    return e(App::basePath() . lurl($path, $query, $lang));
}

function asset(string $path): string
{
    $file = (defined('PUBLIC_DIR') ? PUBLIC_DIR : '') . '/assets/' . $path;
    $v = is_file($file) ? (string) filemtime($file) : PEPITE_VERSION;
    return e(App::basePath() . '/assets/' . $path . '?v=' . $v);
}

function csrf_field(): string
{
    return Csrf::field();
}

function redirect_to(string $path, array $query = []): never
{
    App::redirect(lurl($path, $query));
}

function back_with(array $input, array $errors, string $path): never
{
    Pepite\Session::keepForm($input, $errors);
    redirect_to($path);
}

function flash(string $type, string $message): void
{
    Pepite\Session::flash($type, $message);
}

/** Field error message, already translated and escaped. */
function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="ferr" id="' . e($field) . '-err">' . e(t($errors[$field]['key'], $errors[$field]['vars'] ?? [])) . '</p>';
}

function field_attrs(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . e($field) . '-err"' : '';
}

/** Left-to-right isolate for e-mails, URLs, RIB and references inside Arabic text. */
function ltr(string $value, string $class = 'ltr'): string
{
    return '<bdi dir="ltr" class="' . e($class) . '">' . e($value) . '</bdi>';
}

function icon(string $name, string $class = ''): string
{
    static $set = null;
    $set ??= require PRIVATE_DIR . '/views/partials/icons.php';
    $d = $set[$name] ?? '';
    return '<svg class="ic ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function logo_mark(): string
{
    return '<svg class="mark" viewBox="0 0 64 64" aria-hidden="true"><path d="M6 4H42L58 20V40L42 52H24V60H6Z" fill="#405BD5"/><path d="M23 19 42 17 44.5 35 25.5 39Z" fill="#fff"/></svg>';
}

function role_label(string $role): string
{
    return t('role.' . $role);
}

function user_initial(?array $user): string
{
    $name = trim((string) ($user['display_name'] ?? '?'));
    return mb_strtoupper(mb_substr($name, 0, 1));
}

function current_user(): ?array
{
    return Auth::user();
}

/** Active categories in the current language (cached per request). */
function nav_categories(): array
{
    static $cache = [];
    $lang = I18n::lang();
    if (!isset($cache[$lang])) {
        try {
            $cache[$lang] = Pepite\Db::all('SELECT slug, icon, name_' . $lang . ' AS name FROM categories WHERE is_active = 1 ORDER BY sort_order, id');
        } catch (Throwable) {
            $cache[$lang] = [];
        }
    }
    return $cache[$lang];
}
