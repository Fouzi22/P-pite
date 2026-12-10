<?php
declare(strict_types=1);

namespace Pepite;

final class Session
{
    public const IDLE_SHORT = 4 * 3600;        // 4 h sans activité
    public const IDLE_REMEMBER = 30 * 86400;  // 30 jours avec « Rester connecté »

    public static function start(): void
    {
        $dir = PRIVATE_DIR . '/storage/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::IDLE_REMEMBER);
        session_name('pepite_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => (App::basePath() ?: '') . '/',
            'secure' => App::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $limit = !empty($_SESSION['_remember']) ? self::IDLE_REMEMBER : self::IDLE_SHORT;
        if (isset($_SESSION['_last']) && $now - (int) $_SESSION['_last'] > $limit) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_last'] = $now;
    }

    /** New session id after login or privilege change; optional persistent cookie. */
    public static function renew(bool $remember = false): void
    {
        session_regenerate_id(true);
        $_SESSION['_remember'] = $remember;
        if ($remember) {
            setcookie(session_name(), session_id(), [
                'expires' => time() + self::IDLE_REMEMBER,
                'path' => (App::basePath() ?: '') . '/',
                'secure' => App::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function takeFlashes(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** Keeps submitted values and errors for the next request (form redisplay). */
    public static function keepForm(array $input, array $errors): void
    {
        unset($input['_csrf'], $input['password'], $input['password_confirm'], $input['current_password'], $input['new_password'], $input['install_key']);
        $_SESSION['_old'] = $input;
        $_SESSION['_errors'] = $errors;
    }

    public static function takeForm(): array
    {
        $r = ['old' => $_SESSION['_old'] ?? [], 'errors' => $_SESSION['_errors'] ?? []];
        unset($_SESSION['_old'], $_SESSION['_errors']);
        return $r;
    }
}
