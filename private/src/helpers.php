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
    $v = PEPITE_VERSION . (is_file($file) ? '-' . filemtime($file) : '');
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

/** URL publique d'un fichier téléversé (public/uploads/...). */
function upload_url(?string $path): string
{
    return $path ? e(App::basePath() . '/uploads/' . ltrim($path, '/')) : '';
}

/** lang/dir sur un texte affiché dans une autre langue que l'interface (description originale). */
function lang_attr(string $lang): string
{
    if ($lang === I18n::lang() || $lang === '') {
        return '';
    }
    return ' lang="' . e($lang) . '" dir="' . ($lang === 'ar' ? 'rtl' : 'ltr') . '"';
}

function project_logo(array $p, int $size = 44): string
{
    $style = '--c:' . e($p['accent_color'] ?? '#405BD5') . ';--s:' . $size . 'px';
    if (!empty($p['logo_path'])) {
        return '<span class="lg has-img" style="' . $style . '"><img src="' . upload_url($p['logo_path']) . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy" decoding="async"></span>';
    }
    return '<span class="lg" style="' . $style . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr((string) $p['name'], 0, 1))) . '</span>';
}

function platform_label(string $pl): string
{
    return $pl === 'web' ? t('platform.web') : ($pl === 'android' ? 'Android' : 'iOS');
}

function platform_chips(array $p): string
{
    $out = '';
    foreach ($p['platforms'] as $pl) {
        $out .= '<span class="pl">' . icon($pl) . e(platform_label($pl)) . '</span>';
    }
    return $out . '<span class="pl ' . ($p['is_free'] ? 'free' : 'paid') . '">' . e(t($p['is_free'] ? 'price.free' : 'price.paid')) . '</span>';
}

function product_lang_label(string $code): string
{
    return t('plang.' . $code);
}

/** Lien de sortie compté vers le site ou la boutique officielle. */
function out_url(array $p, string $target): string
{
    return href('/sortie/' . (int) $p['id'] . '/' . $target);
}

/** Montant en dinars algériens, insécable. */
function da(int $amount): string
{
    return '<span class="nw">' . e(I18n::number($amount)) . ' ' . e(t('boost.da')) . '</span>';
}

/** Valeur à copier (référence, RIB, e-mail), toujours affichée de gauche à droite. */
function copy_value(string $value, string $label, bool $mixed = false): string
{
    // $mixed : texte qui peut contenir de l'arabe (objet d'e-mail) — sens déterminé par son contenu.
    return '<span class="cpv">' . ($mixed ? '<bdi dir="auto" class="ref wrap">' . e($value) . '</bdi>' : ltr($value, 'ref wrap')) . '<button type="button" class="copy" data-copy="' . e($value) . '" aria-label="' . e(t('boost.copy', ['what' => $label])) . '">' . icon('copy') . '<span class="ok">' . e(t('boost.copied')) . '</span></button></span>';
}

function order_status(string $status): string
{
    $cls = ['awaiting_payment' => 'pending', 'paid' => 'approved', 'refused' => 'rejected', 'cancelled' => 'draft', 'expired' => 'draft'][$status] ?? 'draft';
    return '<span class="st-badge ' . $cls . '">' . e(t('boost.status.' . $status)) . '</span>';
}
