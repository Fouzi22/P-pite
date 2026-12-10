<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Audit;
use Pepite\Boost;
use Pepite\Db;
use Pepite\HttpException;
use Pepite\Validator;

/** Administration du Boost : offres, commandes, vérification des virements, campagnes. Réservé à l'administrateur. */
final class AdminBoostController extends Controller
{
    private function admin(): array
    {
        return $this->requireRole('admin');
    }

    /* ---------- Offres ---------- */

    public function offers(): void
    {
        $this->admin();
        $rows = Boost::offers(false);
        foreach ($rows as &$o) {
            $o['used'] = Boost::usedSlots($o['placement']);
            $o['sold'] = (int) Db::value("SELECT COUNT(*) FROM boost_orders WHERE offer_id = ? AND status = 'paid'", [$o['id']]);
        }
        unset($o);
        $edit = isset($_GET['modifier']) ? Db::one('SELECT * FROM boost_offers WHERE id = ?', [(int) $_GET['modifier']]) : null;
        $this->space('admin/boost-offers', ['rows' => $rows, 'edit' => $edit], t('menu.offers'), 'offers');
    }

    public function saveOffer(): void
    {
        $this->admin();
        $in = $this->input();
        $id = (int) ($in['id'] ?? 0);
        $v = (new Validator($in))
            ->required('name_fr', 'name_ar', 'name_en', 'price_da', 'duration_days', 'placement', 'max_slots')
            ->between('name_fr', 2, 60)->between('name_ar', 2, 60)->between('name_en', 2, 60)
            ->in('placement', Boost::PLACEMENTS)
            ->custom('price_da', ctype_digit($in['price_da'] ?? '') && (int) $in['price_da'] >= 100 && (int) $in['price_da'] <= 10_000_000, 'boost.err.price')
            ->custom('duration_days', ctype_digit($in['duration_days'] ?? '') && (int) $in['duration_days'] >= 1 && (int) $in['duration_days'] <= 365, 'boost.err.duration')
            ->custom('max_slots', ctype_digit($in['max_slots'] ?? '') && (int) $in['max_slots'] >= 1 && (int) $in['max_slots'] <= 20, 'boost.err.slots');
        if ($v->fails()) {
            back_with($in, $v->errors(), '/admin/boost/offres' . ($id ? '?modifier=' . $id : ''));
        }
        $data = [trim($in['name_fr']), trim($in['name_ar']), trim($in['name_en']), (int) $in['price_da'], (int) $in['duration_days'], $in['placement'], (int) $in['max_slots'], !empty($in['is_active']) ? 1 : 0];
        if ($id) {
            // Les commandes déjà passées gardent leur instantané : modifier une offre ne change pas leur prix.
            Db::run('UPDATE boost_offers SET name_fr = ?, name_ar = ?, name_en = ?, price_da = ?, duration_days = ?, placement = ?, max_slots = ?, is_active = ? WHERE id = ?', [...$data, $id]);
        } else {
            $id = Db::insert(
                'INSERT INTO boost_offers (name_fr, name_ar, name_en, price_da, duration_days, placement, max_slots, is_active, code, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [...$data, 'offre-' . bin2hex(random_bytes(4)), 100 + (int) Db::value('SELECT COUNT(*) FROM boost_offers')]
            );
        }
        Audit::log('boost.offer_saved', 'offer', $id, ['name' => trim($in['name_fr']), 'price' => (int) $in['price_da'], 'days' => (int) $in['duration_days']]);
        flash('success', t('boost.flash.offer_saved'));
        redirect_to('/admin/boost/offres');
    }

    /* ---------- Commandes et paiements ---------- */

    public function orders(): void
    {
        $this->admin();
        Boost::sweep();
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = in_array($_GET['statut'] ?? '', ['awaiting_payment', 'paid', 'refused', 'cancelled', 'expired'], true) ? $_GET['statut'] : '';
        if ($q !== '') {
            $found = Boost::search($q, 50);
            if (count($found) === 1) {
                redirect_to('/admin/boost/commandes/' . $found[0]['reference']);
            }
            $rows = $found;
        } else {
            $rows = Db::all(
                "SELECT o.reference, o.transfer_ref, o.status, o.price_da, o.created_at, o.receipt_noted_at, o.expires_at, o.offer_name_fr, o.offer_name_ar, o.offer_name_en,
                        o.duration_days, r.name AS project_name, u.display_name AS developer
                 FROM boost_orders o JOIN projects p ON p.id = o.project_id JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
                 JOIN users u ON u.id = o.developer_id " . ($status !== '' ? 'WHERE o.status = ?' : "WHERE o.status = 'awaiting_payment'") . '
                 ORDER BY ' . ($status === '' || $status === 'awaiting_payment' ? 'o.receipt_noted_at IS NULL, o.created_at ASC' : 'o.id DESC') . ' LIMIT 200',
                $status !== '' ? [$status] : []
            );
        }
        $counts = array_column(Db::all('SELECT status, COUNT(*) n FROM boost_orders GROUP BY status'), 'n', 'status');
        $this->space('admin/boost-orders', ['rows' => $rows, 'q' => $q, 'status' => $status ?: ($q === '' ? 'awaiting_payment' : ''), 'counts' => $counts], t('menu.orders'), 'orders');
    }

    private function find(string $ref): array
    {
        $this->admin();
        Boost::sweep();
        $o = Boost::findOrder($ref);
        if ($o === null) {
            throw new HttpException(404);
        }
        return $o;
    }

    public function order(string $ref): void
    {
        $o = $this->find($ref);
        $history = Db::all(
            "SELECT a.action, a.details, a.created_at, u.display_name AS actor FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id
             WHERE a.target_type = 'order' AND a.target_id = ? ORDER BY a.id",
            [$o['id']]
        );
        $this->space('admin/boost-order', ['o' => $o, 'history' => $history, 'results' => Boost::campaignResults($o)], t('boost.order.title', ['ref' => $o['reference']]), 'orders');
    }

    public function noteReceipt(string $ref): void
    {
        $o = $this->find($ref);
        Boost::noteReceipt($o['reference'], $this->admin());
        flash('success', t('boost.flash.receipt_noted'));
        redirect_to('/admin/boost/commandes/' . $o['reference']);
    }

    public function confirm(string $ref): void
    {
        $o = $this->find($ref);
        $in = $this->input();
        $res = Boost::confirm($o['reference'], (string) ($in['transfer_ref'] ?? ''), !empty($in['checked']), $this->admin());
        if (!$res['ok']) {
            $field = $res['error'] === 'boost.err.not_checked' ? 'checked' : 'transfer_ref';
            back_with($in, [$field => ['key' => $res['error'], 'vars' => $res['vars'] ?? []]], '/admin/boost/commandes/' . $o['reference']);
        }
        flash('success', t('boost.flash.confirmed', ['ref' => $o['reference']]));
        redirect_to('/admin/boost/commandes/' . $o['reference']);
    }

    public function refuse(string $ref): void
    {
        $o = $this->find($ref);
        $in = $this->input();
        $res = Boost::refuse($o['reference'], (string) ($in['reason'] ?? ''), $this->admin());
        if (!$res['ok']) {
            back_with($in, ['reason' => ['key' => $res['error']]], '/admin/boost/commandes/' . $o['reference']);
        }
        flash('success', t('boost.flash.refused'));
        redirect_to('/admin/boost/commandes/' . $o['reference']);
    }

    /* ---------- Campagnes ---------- */

    public function campaigns(): void
    {
        $this->admin();
        $tab = in_array($_GET['statut'] ?? '', ['active', 'ended'], true) ? $_GET['statut'] : 'active';
        $where = $tab === 'active' ? 'c.cancelled_at IS NULL AND c.ends_at > NOW()' : '(c.cancelled_at IS NOT NULL OR c.ends_at <= NOW())';
        $rows = Db::all(
            "SELECT c.*, o.reference, o.price_da, o.offer_name_fr, o.offer_name_ar, o.offer_name_en, r.name AS project_name, p.slug, p.accent_color, r.logo_path,
                    (SELECT COALESCE(SUM(s.views),0) FROM project_stats_daily s WHERE s.project_id = c.project_id AND s.day BETWEEN DATE(c.starts_at) AND DATE(LEAST(c.ends_at, NOW()))) AS views,
                    (SELECT COALESCE(SUM(s.clicks_web + s.clicks_android + s.clicks_ios),0) FROM project_stats_daily s WHERE s.project_id = c.project_id AND s.day BETWEEN DATE(c.starts_at) AND DATE(LEAST(c.ends_at, NOW()))) AS clicks
             FROM campaigns c JOIN boost_orders o ON o.id = c.order_id JOIN projects p ON p.id = c.project_id
             JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
             WHERE {$where} ORDER BY " . ($tab === 'active' ? 'c.ends_at ASC' : 'c.ends_at DESC') . ' LIMIT 200'
        );
        $this->space('admin/boost-campaigns', ['rows' => $rows, 'tab' => $tab], t('menu.campaigns'), 'campaigns');
    }

    public function stopCampaign(string $id): void
    {
        $admin = $this->admin();
        if (Boost::stopCampaign((int) $id, (string) ($_POST['reason'] ?? ''), $admin)) {
            flash('success', t('boost.flash.stopped'));
        } else {
            flash('error', t('boost.err.reason'));
        }
        redirect_to('/admin/boost/campagnes');
    }
}
