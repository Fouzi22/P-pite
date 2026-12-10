<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Auth;
use Pepite\Catalog;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\Stats;

/** Favoris : réservés aux comptes Client et Développeur, synchronisés en base (tous les appareils). */
final class FavoriteController extends Controller
{
    public function index(): void
    {
        $this->requireRole('client', 'developer');
        $ids = array_column(Db::all('SELECT project_id FROM favorites WHERE user_id = ? ORDER BY created_at DESC', [Auth::id()]), 'project_id');
        $items = Catalog::byIds($ids);
        $this->space('account/home', ['items' => $items, 'favIds' => array_map('intval', $ids)], t('space.client.favorites'), 'favorites');
    }

    public function toggle(string $id): void
    {
        $this->requireRole('client', 'developer');
        $pid = (int) $id;
        $p = Catalog::byIds([$pid])[0] ?? null;
        if ($p === null) {
            throw new HttpException(404);
        }
        $uid = Auth::id();
        $exists = (bool) Db::value('SELECT 1 FROM favorites WHERE user_id = ? AND project_id = ?', [$uid, $pid]);
        if ($exists) {
            Db::run('DELETE FROM favorites WHERE user_id = ? AND project_id = ?', [$uid, $pid]);
        } else {
            Db::run('INSERT IGNORE INTO favorites (user_id, project_id) VALUES (?, ?)', [$uid, $pid]);
            if ((int) $p['owner_id'] !== $uid) {
                Stats::hit($pid, 'favorites');
            }
        }
        $now = !$exists;
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['fav' => $now, 'label' => t($now ? 'project.fav.on' : 'project.fav.off')], JSON_UNESCAPED_UNICODE);
            return;
        }
        flash('success', t($now ? 'project.fav.added' : 'project.fav.removed'));
        $back = (string) ($_POST['back'] ?? '');
        redirect_to(preg_match('#^/[a-z0-9/_?=&%-]*$#i', $back) ? $back : '/projet/' . $p['slug']);
    }
}
