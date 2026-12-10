<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Boost;
use Pepite\Db;
use Pepite\HttpException;

/** Boost côté développeur : uniquement ses projets approuvés et ses propres commandes. */
final class BoostController extends Controller
{
    private function me(): array
    {
        return $this->requireRole('developer');
    }

    public function choose(): void
    {
        $u = $this->me();
        $projects = Boost::boostableProjects((int) $u['id']);
        $pid = (int) ($_GET['projet'] ?? ($projects[0]['id'] ?? 0));
        $project = null;
        foreach ($projects as $p) {
            if ((int) $p['id'] === $pid) {
                $project = $p;
            }
        }
        $offers = [];
        if ($project) {
            foreach (Boost::offers() as $o) {
                $o['blocker'] = Boost::blocker((int) $project['id'], $o);
                $o['free_slots'] = max(0, (int) $o['max_slots'] - Boost::usedSlots($o['placement']));
                $offers[] = $o;
            }
        }
        $this->space('boost/choose', [
            'projects' => $projects, 'project' => $project, 'offers' => $offers, 'paymentReady' => Boost::paymentDetails() !== null,
        ], t('menu.boost'), 'boost');
    }

    private function projectAndOffer(string $pid, string $oid): array
    {
        $u = $this->me();
        $project = null;
        foreach (Boost::boostableProjects((int) $u['id']) as $p) {
            if ((int) $p['id'] === (int) $pid) {
                $project = $p;
            }
        }
        $offer = Db::one('SELECT * FROM boost_offers WHERE id = ?', [(int) $oid]);
        if ($project === null || $offer === null) {
            throw new HttpException(404);
        }
        return [$u, $project, $offer];
    }

    public function recap(string $pid, string $oid): void
    {
        [, $project, $offer] = $this->projectAndOffer($pid, $oid);
        $this->space('boost/recap', [
            'project' => $project, 'offer' => $offer, 'blocker' => Boost::blocker((int) $project['id'], $offer), 'pay' => Boost::paymentDetails(),
        ], t('boost.recap.title'), 'boost');
    }

    public function order(string $pid, string $oid): void
    {
        [$u, $project, $offer] = $this->projectAndOffer($pid, $oid);
        if (empty($_POST['understood'])) {
            back_with($_POST, ['understood' => ['key' => 'val.accepted']], '/dev/boost/' . (int) $pid . '/' . (int) $oid);
        }
        $res = Boost::createOrder($project, $offer, $u);
        if (!$res['ok']) {
            flash('error', t($res['error']));
            redirect_to('/dev/boost/' . (int) $pid . '/' . (int) $oid);
        }
        flash('success', t('boost.flash.ordered', ['ref' => $res['reference']]));
        redirect_to('/dev/commandes/' . $res['reference']);
    }

    public function orders(): void
    {
        $u = $this->me();
        Boost::sweep();
        $rows = Db::all(
            "SELECT o.*, r.name AS project_name, c.starts_at, c.ends_at, c.cancelled_at FROM boost_orders o
             JOIN projects p ON p.id = o.project_id JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
             LEFT JOIN campaigns c ON c.order_id = o.id WHERE o.developer_id = ? ORDER BY o.id DESC",
            [$u['id']]
        );
        $this->space('boost/orders', ['rows' => $rows], t('menu.orders'), 'orders');
    }

    private function ownOrder(string $ref): array
    {
        $u = $this->me();
        Boost::sweep();
        $o = Boost::findOrder($ref);
        if ($o === null || (int) $o['developer_id'] !== (int) $u['id']) {
            throw new HttpException(404);
        }
        return $o;
    }

    public function show(string $ref): void
    {
        $o = $this->ownOrder($ref);
        $this->space('boost/order', ['o' => $o, 'results' => Boost::campaignResults($o)], t('boost.order.title', ['ref' => $o['reference']]), 'orders');
    }

    public function cancel(string $ref): void
    {
        $o = $this->ownOrder($ref);
        if (Boost::cancelByDeveloper($o['reference'], (int) $o['developer_id'])) {
            flash('success', t('boost.flash.cancelled'));
        } else {
            flash('error', t('boost.err.already_done'));
        }
        redirect_to('/dev/commandes/' . $o['reference']);
    }
}
