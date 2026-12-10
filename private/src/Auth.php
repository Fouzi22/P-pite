<?php
declare(strict_types=1);

namespace Pepite;

final class Auth
{
    public const ROLES = ['client', 'developer', 'moderator', 'admin'];
    public const PUBLIC_ROLES = ['client', 'developer'];

    private static ?array $user = null;

    /** Loads the signed-in user from the session and re-checks status on every request. */
    public static function load(): void
    {
        self::$user = null;
        $id = (int) ($_SESSION['uid'] ?? 0);
        if ($id <= 0) {
            return;
        }
        $u = Db::one('SELECT id, email, display_name, role, status, preferred_lang, session_version FROM users WHERE id = ?', [$id]);
        if ($u === null || $u['status'] !== 'active' || (int) $u['session_version'] !== (int) ($_SESSION['sv'] ?? -1)) {
            self::logout();
            return;
        }
        self::$user = $u;
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user ? (int) self::$user['id'] : null;
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function is(string ...$roles): bool
    {
        return self::$user !== null && in_array(self::$user['role'], $roles, true);
    }

    /**
     * @return array{ok:bool, error?:string, user?:array}
     */
    public static function attempt(string $email, string $password, bool $remember): array
    {
        $email = mb_strtolower(trim($email));
        $ip = App::clientIp();
        if (Throttle::tooMany('login', $email, 5, 900) || Throttle::tooMany('login-ip', $ip, 30, 900)) {
            return ['ok' => false, 'error' => 'auth.error.throttled'];
        }
        $u = Db::one('SELECT * FROM users WHERE email = ?', [$email]);
        // Same work whether the account exists or not.
        $hash = $u['password_hash'] ?? '$2y$10$y/ayx5vpp8XgpD361yWvwumHGxqcs/nZ1XU8oVltYQoiqEYW/rREK';
        $valid = password_verify($password, $hash);
        if ($u === null || !$valid) {
            Throttle::hit('login', $email);
            Throttle::hit('login-ip', $ip);
            return ['ok' => false, 'error' => 'auth.error.invalid'];
        }
        if ($u['status'] !== 'active') {
            return ['ok' => false, 'error' => 'auth.error.suspended'];
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        Throttle::clear('login', $email);
        Db::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$u['id']]);
        self::loginAs($u, $remember);
        return ['ok' => true, 'user' => $u];
    }

    public static function loginAs(array $u, bool $remember = false): void
    {
        Session::renew($remember);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['sv'] = (int) $u['session_version'];
        self::load();
    }

    public static function logout(): void
    {
        $keep = ['_csrf' => $_SESSION['_csrf'] ?? null];
        $_SESSION = array_filter($keep);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
    }

    /** Invalidates other sessions of this user (password change, role change). */
    public static function bumpSessionVersion(int $userId, bool $keepCurrent): void
    {
        Db::run('UPDATE users SET session_version = session_version + 1 WHERE id = ?', [$userId]);
        if ($keepCurrent && self::id() === $userId) {
            $_SESSION['sv'] = (int) Db::value('SELECT session_version FROM users WHERE id = ?', [$userId]);
            session_regenerate_id(true);
        }
    }

    /** Space where each role lands after signing in. */
    public static function homePath(?string $role = null): string
    {
        return match ($role ?? (self::$user['role'] ?? '')) {
            'admin' => '/admin',
            'moderator' => '/moderation',
            'developer' => '/dev',
            'client' => '/compte',
            default => '/',
        };
    }
}
