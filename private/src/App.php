<?php
declare(strict_types=1);

namespace Pepite;

use Throwable;

final class App
{
    private static array $config = [];
    private static string $basePath = '';
    private static string $path = '/';

    /** Configuration seule, sans requête HTTP (scripts en ligne de commande, tâches planifiées). */
    public static function configure(array $config): void
    {
        self::$config = $config;
        I18n::set((string) ($config['default_lang'] ?? 'fr'));
    }

    public static function run(array $config): void
    {
        self::$config = $config;
        set_exception_handler([self::class, 'handleException']);

        self::$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        if (self::$basePath === '.' || self::$basePath === '/') {
            self::$basePath = '';
        }

        self::sendSecurityHeaders();
        Session::start();

        $uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        if (self::$basePath !== '' && str_starts_with($uri, self::$basePath)) {
            $uri = substr($uri, strlen(self::$basePath));
        }
        $uri = '/' . ltrim($uri, '/');

        Auth::load();

        if (!preg_match('#^/(fr|ar|en)(/.*)?$#', $uri, $m)) {
            $lang = I18n::detect();
            I18n::set($lang);
            if ($uri === '/' || $uri === '') {
                self::redirect('/' . $lang . '/');
            }
            throw new HttpException(404);
        }

        I18n::set($m[1]);
        I18n::rememberChoice($m[1]);
        $path = $m[2] ?? '/';
        if ($path === '') {
            $path = '/';
        }
        if ($path !== '/' && str_ends_with($path, '/')) {
            self::redirect('/' . $m[1] . rtrim($path, '/') . self::queryString());
        }
        self::$path = $path;

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // Envoi plus lourd que post_max_size : PHP vide $_POST et $_FILES. On l'explique au lieu d'un faux « session expirée ».
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($method === 'POST' && $_POST === [] && $length > Uploads::iniBytes((string) ini_get('post_max_size'))) {
            Session::flash('error', t('upload.post_too_big', ['max' => Uploads::human(Uploads::maxBytes())]));
            $back = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
            self::redirect(preg_match('#^/(fr|ar|en)/[a-z0-9/_-]*$#', $back) ? substr($back, strlen(self::$basePath)) : '/' . $m[1] . '/');
        }
        if ($method === 'POST' && !Csrf::check($_POST['_csrf'] ?? null)) {
            // 403 standard (Apache transforme les codes inconnus comme 419 en 500), message « session expirée ».
            throw new HttpException(403, 'csrf');
        }

        Router::dispatch($method, $path);
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $value = self::$config;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    /** Path after the language prefix, e.g. "/connexion". */
    public static function path(): string
    {
        return self::$path;
    }

    public static function queryString(): string
    {
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        return $qs === '' ? '' : '?' . $qs;
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function redirect(string $to, int $status = 303): never
    {
        if (!preg_match('#^https?://#', $to)) {
            $to = self::$basePath . $to;
        }
        header('Location: ' . $to, true, $status);
        exit;
    }

    private static function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    public static function handleException(Throwable $e): void
    {
        $status = $e instanceof HttpException ? $e->status : 500;
        $variant = $e instanceof HttpException && $e->getMessage() === 'csrf' ? 419 : $status;
        if ($status === 500) {
            error_log('[Pépite] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        }
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }
        try {
            if (!I18n::isSet()) {
                I18n::set(I18n::detect());
            }
            echo View::render('errors/error', [
                'status' => $status,
                'variant' => $variant,
                'detail' => self::config('debug') && $status === 500 ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : null,
            ], 'public', ['title' => t('error.' . $variant . '.title')]);
        } catch (Throwable $inner) {
            error_log('[Pépite] error page failed: ' . $inner->getMessage());
            echo 'Erreur ' . $status;
        }
    }
}
