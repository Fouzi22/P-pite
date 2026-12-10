<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\App;
use Pepite\Audit;
use Pepite\Auth;
use Pepite\Db;
use Pepite\I18n;
use Pepite\Validator;

final class AccountController extends Controller
{
    public function home(): void
    {
        $this->requireRole('client');
        $this->space('account/home', [], t('space.client.favorites'), 'favorites');
    }

    public function profile(): void
    {
        $u = Db::one('SELECT id, email, display_name, role, preferred_lang, created_at FROM users WHERE id = ?', [Auth::id()]);
        $this->space('account/profile', ['u' => $u], t('profile.title'), 'profile');
    }

    public function saveProfile(): void
    {
        $in = $this->input();
        $u = Db::one('SELECT * FROM users WHERE id = ?', [Auth::id()]);
        $email = mb_strtolower(trim($in['email'] ?? ''));
        $v = (new Validator($in))
            ->required('display_name', 'email')
            ->between('display_name', 2, 120)
            ->email('email')
            ->in('preferred_lang', array_keys(I18n::LANGS));
        $emailChanged = $email !== $u['email'];
        if ($emailChanged) {
            $v->custom('current_password', password_verify((string) ($in['current_password'] ?? ''), $u['password_hash']), 'profile.error.current_password');
            if (Db::value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $u['id']])) {
                $v->custom('email', false, 'auth.error.email_taken');
            }
        }
        if ($v->fails()) {
            back_with($in, $v->errors(), '/compte/profil');
        }
        Db::run('UPDATE users SET display_name = ?, email = ?, preferred_lang = ? WHERE id = ?', [trim($in['display_name']), $email, $in['preferred_lang'], $u['id']]);
        if ($emailChanged) {
            Audit::log('user.email_changed', 'user', (int) $u['id']);
        }
        flash('success', I18n::t('profile.saved', [], $in['preferred_lang']));
        // La langue préférée devient celle de l'interface.
        App::redirect(lurl('/compte/profil', [], $in['preferred_lang']));
    }

    public function changePassword(): void
    {
        $in = $this->input();
        $u = Db::one('SELECT * FROM users WHERE id = ?', [Auth::id()]);
        $v = (new Validator($in))->required('current_password')->password('new_password')->same('password_confirm', 'new_password');
        $v->custom('current_password', password_verify((string) ($in['current_password'] ?? ''), $u['password_hash']), 'profile.error.current_password');
        if ($v->fails()) {
            back_with([], $v->errors(), '/compte/profil');
        }
        Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($in['new_password'], PASSWORD_DEFAULT), $u['id']]);
        Auth::bumpSessionVersion((int) $u['id'], true); // déconnecte les autres appareils
        Audit::log('user.password_changed', 'user', (int) $u['id']);
        flash('success', t('profile.password_saved'));
        redirect_to('/compte/profil');
    }
}
