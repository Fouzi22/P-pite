<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\App;
use Pepite\Audit;
use Pepite\Auth;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\I18n;
use Pepite\Mailer;
use Pepite\Throttle;
use Pepite\Validator;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        $fav = (string) ($_GET['favori'] ?? '');
        if (preg_match('/^[a-z0-9-]{1,90}$/', $fav)) {
            // Après connexion, retour sur la fiche pour enregistrer le favori.
            $_SESSION['_intended'] = '/projet/' . $fav;
            flash('info', t('project.fav.login'));
            redirect_to('/connexion');
        }
        $this->view('auth/login', [], ['title' => t('auth.login.title')]);
    }

    public function login(): void
    {
        $in = $this->input();
        $v = (new Validator($in))->required('email', 'password')->email('email');
        if ($v->fails()) {
            back_with($in, $v->errors(), '/connexion');
        }
        $res = Auth::attempt($in['email'], $in['password'], !empty($in['remember']));
        if (!$res['ok']) {
            flash('error', t($res['error']));
            back_with($in, [], '/connexion');
        }
        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        $lang = $res['user']['preferred_lang'] ?? I18n::lang();
        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            App::redirect(lurl($intended));
        }
        App::redirect(lurl(Auth::homePath(), [], isset(I18n::LANGS[$lang]) ? $lang : null));
    }

    public function registerForm(): void
    {
        $role = in_array($_GET['role'] ?? '', Auth::PUBLIC_ROLES, true) ? $_GET['role'] : 'client';
        $this->view('auth/register', ['role' => $role], ['title' => t('auth.register.title')]);
    }

    public function register(): void
    {
        $in = $this->input();
        $v = (new Validator($in))
            ->required('display_name', 'email')
            ->between('display_name', 2, 120)
            ->email('email')
            ->password('password')
            ->same('password_confirm', 'password')
            ->in('role', Auth::PUBLIC_ROLES) // Inscription publique : jamais de rôle de gestion.
            ->accepted('terms');
        $email = mb_strtolower(trim($in['email'] ?? ''));
        if (!$v->fails() && Db::value('SELECT 1 FROM users WHERE email = ?', [$email])) {
            $v->custom('email', false, 'auth.error.email_taken');
        }
        if (Throttle::tooMany('register-ip', App::clientIp(), 10, 3600)) {
            $v->custom('email', false, 'auth.error.throttled');
        }
        if ($v->fails()) {
            back_with($in, $v->errors(), '/inscription');
        }
        Throttle::hit('register-ip', App::clientIp());
        $id = Db::insert(
            'INSERT INTO users (email, password_hash, display_name, role, preferred_lang) VALUES (?, ?, ?, ?, ?)',
            [$email, password_hash($in['password'], PASSWORD_DEFAULT), trim($in['display_name']), $in['role'], I18n::lang()]
        );
        $user = Db::one('SELECT * FROM users WHERE id = ?', [$id]);
        Auth::loginAs($user);
        Audit::log('user.registered', 'user', $id, ['role' => $in['role']]);
        flash('success', t('auth.register.welcome', ['name' => $user['display_name']]));
        redirect_to(Auth::homePath());
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', t('auth.logout.done'));
        redirect_to('/');
    }

    public function forgotForm(): void
    {
        $this->view('auth/forgot', [], ['title' => t('auth.forgot.title')]);
    }

    public function forgot(): void
    {
        $in = $this->input();
        $v = (new Validator($in))->required('email')->email('email');
        if ($v->fails()) {
            back_with($in, $v->errors(), '/mot-de-passe-oublie');
        }
        $email = mb_strtolower(trim($in['email']));
        $limited = Throttle::tooMany('reset', $email, 3, 3600) || Throttle::tooMany('reset-ip', App::clientIp(), 10, 3600);
        if (!$limited) {
            Throttle::hit('reset', $email);
            Throttle::hit('reset-ip', App::clientIp());
            $u = Db::one("SELECT id, email, display_name, preferred_lang FROM users WHERE email = ? AND status = 'active'", [$email]);
            if ($u) {
                $token = bin2hex(random_bytes(32));
                Db::run('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$u['id']]);
                Db::run(
                    'INSERT INTO password_resets (user_id, token_hash, expires_at, ip) VALUES (?, ?, NOW() + INTERVAL 1 HOUR, ?)',
                    [$u['id'], hash('sha256', $token), App::clientIp()]
                );
                $lang = isset(I18n::LANGS[$u['preferred_lang']]) ? $u['preferred_lang'] : I18n::lang();
                $link = rtrim((string) App::config('base_url', ''), '/') . lurl('/reinitialiser/' . $token, [], $lang);
                Mailer::send(
                    $u['email'],
                    I18n::t('mail.reset.subject', [], $lang),
                    I18n::t('mail.reset.body', ['name' => $u['display_name'], 'link' => $link], $lang)
                );
            }
        }
        // Même message dans tous les cas : on ne révèle pas si un compte existe.
        flash('success', t('auth.forgot.sent'));
        redirect_to('/mot-de-passe-oublie');
    }

    private function validToken(string $token): ?array
    {
        return Db::one(
            'SELECT r.id, r.user_id FROM password_resets r JOIN users u ON u.id = r.user_id
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW() AND u.status = \'active\'',
            [hash('sha256', $token)]
        );
    }

    public function resetForm(string $token): void
    {
        $this->view('auth/reset', ['token' => $token, 'valid' => $this->validToken($token) !== null], ['title' => t('auth.reset.title')]);
    }

    public function reset(string $token): void
    {
        $row = $this->validToken($token);
        if ($row === null) {
            throw new HttpException(410);
        }
        $in = $this->input();
        $v = (new Validator($in))->password('password')->same('password_confirm', 'password');
        if ($v->fails()) {
            back_with([], $v->errors(), '/reinitialiser/' . $token);
        }
        Db::tx(function () use ($row, $in) {
            Db::run('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash($in['password'], PASSWORD_DEFAULT), $row['user_id']]);
            Db::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$row['user_id']]);
        });
        Auth::logout();
        Audit::log('user.password_reset', 'user', (int) $row['user_id']);
        flash('success', t('auth.reset.done'));
        redirect_to('/connexion');
    }
}
