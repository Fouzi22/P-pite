<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\App;
use Pepite\Audit;
use Pepite\Auth;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\I18n;
use Pepite\Throttle;
use Pepite\Validator;

/** Creates the first administrator. Closed as soon as an administrator exists. */
final class InstallController extends Controller
{
    private function ensureOpen(): void
    {
        if ((int) Db::value("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0) {
            throw new HttpException(404);
        }
    }

    private function keyConfigured(): bool
    {
        $key = (string) App::config('install_key', '');
        return mb_strlen($key) >= 16 && !str_starts_with($key, 'REMPLACEZ-MOI');
    }

    public function form(): void
    {
        $this->ensureOpen();
        $this->view('install/admin', ['keyOk' => $this->keyConfigured()], ['title' => t('install.title')]);
    }

    public function create(): void
    {
        $this->ensureOpen();
        $in = $this->input();
        if (Throttle::tooMany('install', App::clientIp(), 10, 3600)) {
            throw new HttpException(429);
        }
        $v = (new Validator($in))
            ->required('install_key', 'display_name', 'email')
            ->between('display_name', 2, 120)
            ->email('email')
            ->password('password')
            ->same('password_confirm', 'password');
        $keyOk = $this->keyConfigured() && hash_equals((string) App::config('install_key'), (string) ($in['install_key'] ?? ''));
        if (($in['install_key'] ?? '') !== '' && !$keyOk) {
            Throttle::hit('install', App::clientIp());
            $v->custom('install_key', false, 'install.error.key');
        }
        if ($v->fails()) {
            back_with($in, $v->errors(), '/installation');
        }
        $email = mb_strtolower(trim($in['email']));
        $id = Db::tx(function () use ($in, $email) {
            if ((int) Db::value("SELECT COUNT(*) FROM users WHERE role = 'admin' FOR UPDATE") > 0) {
                throw new HttpException(404);
            }
            $existing = Db::value('SELECT id FROM users WHERE email = ?', [$email]);
            if ($existing) {
                Db::run("UPDATE users SET role = 'admin', status = 'active', password_hash = ?, display_name = ?, session_version = session_version + 1 WHERE id = ?",
                    [password_hash($in['password'], PASSWORD_DEFAULT), trim($in['display_name']), $existing]);
                return (int) $existing;
            }
            return Db::insert(
                "INSERT INTO users (email, password_hash, display_name, role, preferred_lang) VALUES (?, ?, ?, 'admin', ?)",
                [$email, password_hash($in['password'], PASSWORD_DEFAULT), trim($in['display_name']), I18n::lang()]
            );
        });
        Auth::loginAs(Db::one('SELECT * FROM users WHERE id = ?', [$id]));
        Audit::log('install.first_admin', 'user', $id);
        flash('success', t('install.done'));
        redirect_to('/admin');
    }
}
