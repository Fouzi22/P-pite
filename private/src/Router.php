<?php
declare(strict_types=1);

namespace Pepite;

final class Router
{
    /**
     * Each route: [method, pattern, [Controller, method], access].
     * access: null = everyone, 'guest' = signed-out only, 'auth' = any signed-in user,
     *         array of roles = only those roles. Checked here for every request, GET and POST.
     */
    public static function dispatch(string $method, string $path): void
    {
        $routes = require PRIVATE_DIR . '/routes.php';
        $allowed = [];
        foreach ($routes as [$verb, $pattern, $handler, $access]) {
            if (!preg_match('#^' . $pattern . '$#u', $path, $m)) {
                continue;
            }
            if ($verb !== $method && !($verb === 'GET' && $method === 'HEAD')) {
                $allowed[] = $verb;
                continue;
            }
            self::authorize($access, $method);
            array_shift($m);
            [$class, $action] = $handler;
            (new $class())->$action(...$m);
            return;
        }
        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            throw new HttpException(405);
        }
        throw new HttpException(404);
    }

    private static function authorize(string|array|null $access, string $method): void
    {
        if ($access === null) {
            return;
        }
        if ($access === 'guest') {
            if (Auth::check()) {
                App::redirect(lurl(Auth::homePath()));
            }
            return;
        }
        if (!Auth::check()) {
            if ($method === 'GET') {
                $_SESSION['_intended'] = App::path() . App::queryString();
                Session::flash('info', t('auth.login_required'));
                App::redirect(lurl('/connexion'));
            }
            throw new HttpException(403);
        }
        if (is_array($access) && !Auth::is(...$access)) {
            throw new HttpException(403);
        }
    }
}
