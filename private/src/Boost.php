<?php
declare(strict_types=1);

namespace Pepite;

use PDOException;

/**
 * Boost : offres, commandes payées par virement CCP / BaridiMob, campagnes.
 * Règles : référence de commande unique ; montant, durée, emplacement et coordonnées figés à l'achat ;
 * une référence de virement ne sert qu'une fois ; une commande ne peut être confirmée qu'une seule fois ;
 * la mise en avant s'arrête d'elle-même à la date de fin.
 */
final class Boost
{
    public const PLACEMENTS = ['home', 'catalogue', 'category'];
    private const REF_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function offers(bool $activeOnly = true): array
    {
        return Db::all('SELECT * FROM boost_offers' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id');
    }

    public static function offerName(array $row, ?string $lang = null): string
    {
        $lang ??= I18n::lang();
        return (string) ($row['offer_name_' . $lang] ?? $row['name_' . $lang] ?? $row['offer_name_fr'] ?? $row['name_fr'] ?? '');
    }

    /** Coordonnées de paiement complètes (sinon aucune commande possible). */
    public static function paymentDetails(): ?array
    {
        $s = Settings::all();
        $holder = trim(mb_strtoupper($s['ccp_holder_last_name']) . ' ' . $s['ccp_holder_first_name']);
        if ($s['ccp_rib'] === '' || $s['receipt_email'] === '' || trim($s['ccp_holder_last_name']) === '') {
            return null;
        }
        return ['holder' => $holder, 'rib' => $s['ccp_rib'], 'email' => $s['receipt_email'], 'expiry_days' => max(1, (int) $s['order_expiry_days'])];
    }

    /** Les commandes non payées passé le délai expirent (appelé au chargement des pages concernées). */
    public static function sweep(): void
    {
        Db::run("UPDATE boost_orders SET status = 'expired' WHERE status = 'awaiting_payment' AND expires_at < NOW()");
    }

    /** Places occupées dans un emplacement : campagnes en cours + commandes en attente de paiement. */
    public static function usedSlots(string $placement): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM campaigns WHERE placement = ? AND cancelled_at IS NULL AND ends_at > NOW()", [$placement])
            + (int) Db::value("SELECT COUNT(*) FROM boost_orders WHERE placement = ? AND status = 'awaiting_payment' AND expires_at >= NOW()", [$placement]);
    }

    /** Projets approuvés du développeur pouvant être boostés. */
    public static function boostableProjects(int $devId): array
    {
        return Db::all(
            "SELECT p.id, p.slug, p.accent_color, r.name, r.logo_path, c.name_" . I18n::lang() . " AS cat_name
             FROM projects p JOIN project_revisions r ON r.id = p.live_revision_id
             LEFT JOIN categories c ON c.id = r.category_id
             WHERE p.owner_id = ? AND p.is_suspended = 0 ORDER BY r.name",
            [$devId]
        );
    }

    /** Raison pour laquelle ce projet ne peut pas prendre cette offre (null si possible). */
    public static function blocker(int $projectId, array $offer): ?string
    {
        if (!(int) $offer['is_active']) {
            return 'boost.err.offer_off';
        }
        $busy = Db::value(
            "SELECT 1 FROM campaigns WHERE project_id = ? AND placement = ? AND cancelled_at IS NULL AND ends_at > NOW()
             UNION SELECT 1 FROM boost_orders WHERE project_id = ? AND placement = ? AND status = 'awaiting_payment' AND expires_at >= NOW() LIMIT 1",
            [$projectId, $offer['placement'], $projectId, $offer['placement']]
        );
        if ($busy) {
            return 'boost.err.already';
        }
        if (self::usedSlots($offer['placement']) >= (int) $offer['max_slots']) {
            return 'boost.err.full';
        }
        return null;
    }

    public static function newReference(): string
    {
        $a = self::REF_ALPHABET;
        do {
            $r = 'PEP-';
            for ($i = 0; $i < 8; $i++) {
                $r .= $a[random_int(0, strlen($a) - 1)];
                if ($i === 3) {
                    $r .= '-';
                }
            }
        } while (Db::value('SELECT 1 FROM boost_orders WHERE reference = ?', [$r]));
        return $r;
    }

    /** Crée la commande avec un instantané de l'offre et des coordonnées. */
    public static function createOrder(array $project, array $offer, array $dev): array
    {
        $pay = self::paymentDetails();
        if ($pay === null) {
            return ['ok' => false, 'error' => 'boost.err.no_payment'];
        }
        return Db::tx(function () use ($project, $offer, $dev, $pay) {
            // Verrou sur l'offre : deux commandes simultanées ne peuvent pas dépasser le nombre de places.
            $offer = Db::one('SELECT * FROM boost_offers WHERE id = ? FOR UPDATE', [$offer['id']]);
            $err = self::blocker((int) $project['id'], $offer);
            if ($err !== null) {
                return ['ok' => false, 'error' => $err];
            }
            $ref = self::newReference();
            $id = Db::insert(
                'INSERT INTO boost_orders (reference, project_id, developer_id, offer_id, offer_name_fr, offer_name_ar, offer_name_en, price_da, duration_days, placement,
                    pay_holder, pay_rib, pay_receipt_email, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() + INTERVAL ? DAY)',
                [$ref, $project['id'], $dev['id'], $offer['id'], $offer['name_fr'], $offer['name_ar'], $offer['name_en'], $offer['price_da'], $offer['duration_days'],
                 $offer['placement'], $pay['holder'], $pay['rib'], $pay['email'], $pay['expiry_days']]
            );
            Audit::log('boost.ordered', 'order', $id, ['reference' => $ref, 'price' => (int) $offer['price_da'], 'name' => $project['name'] ?? '']);
            return ['ok' => true, 'reference' => $ref, 'id' => $id];
        });
    }

    public static function findOrder(string $ref): ?array
    {
        return Db::one(
            "SELECT o.*, r.name AS project_name, p.slug, p.accent_color, r.logo_path, u.display_name AS developer, u.email AS dev_email, u.preferred_lang AS dev_lang,
                    c.id AS campaign_id, c.starts_at, c.ends_at, c.cancelled_at, d.display_name AS decided_by_name
             FROM boost_orders o JOIN projects p ON p.id = o.project_id
             JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
             JOIN users u ON u.id = o.developer_id
             LEFT JOIN campaigns c ON c.order_id = o.id
             LEFT JOIN users d ON d.id = o.decided_by
             WHERE o.reference = ?",
            [strtoupper(trim($ref))]
        );
    }

    /** Recherche par référence de commande ou de virement (partielle, insensible aux espaces et à la casse). */
    public static function search(string $q, int $limit = 10): array
    {
        $n = preg_replace('/[\s]+/', '', strtoupper(trim($q)));
        if ($n === '' || strlen($n) < 3) {
            return [];
        }
        $like = '%' . addcslashes($n, '%_\\') . '%';
        return Db::all(
            "SELECT o.reference, o.transfer_ref, o.status, o.price_da, o.created_at, o.receipt_noted_at, r.name AS project_name, u.display_name AS developer
             FROM boost_orders o JOIN projects p ON p.id = o.project_id JOIN project_revisions r ON r.id = COALESCE(p.live_revision_id, p.current_revision_id)
             JOIN users u ON u.id = o.developer_id
             WHERE REPLACE(o.reference, ' ', '') LIKE ? OR REPLACE(o.transfer_ref, ' ', '') LIKE ?
             ORDER BY o.id DESC LIMIT {$limit}",
            [$like, $like]
        );
    }

    public static function normalizeTransfer(string $t): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($t)));
    }

    public static function noteReceipt(string $ref, array $admin): bool
    {
        $o = self::findOrder($ref);
        if (!$o || !in_array($o['status'], ['awaiting_payment', 'expired'], true) || $o['receipt_noted_at']) {
            return false;
        }
        Db::run('UPDATE boost_orders SET receipt_noted_at = NOW() WHERE id = ? AND receipt_noted_at IS NULL', [$o['id']]);
        Audit::log('payment.receipt_noted', 'order', (int) $o['id'], ['reference' => $o['reference']]);
        return true;
    }

    /**
     * Confirme le paiement après vérification du crédit effectif.
     * @return array{ok:bool, error?:string, vars?:array}
     */
    public static function confirm(string $ref, string $transfer, bool $checked, array $admin): array
    {
        $transfer = self::normalizeTransfer($transfer);
        if (!preg_match('/^[A-Z0-9][A-Z0-9 \/._-]{3,39}$/', $transfer)) {
            return ['ok' => false, 'error' => 'boost.err.transfer_format'];
        }
        if (!$checked) {
            return ['ok' => false, 'error' => 'boost.err.not_checked'];
        }
        $o = self::findOrder($ref);
        if ($o === null) {
            return ['ok' => false, 'error' => 'mod.err.not_found'];
        }
        $dup = Db::value('SELECT reference FROM boost_orders WHERE transfer_ref = ? AND id <> ?', [$transfer, $o['id']]);
        if ($dup) {
            return ['ok' => false, 'error' => 'boost.err.transfer_used', 'vars' => ['ref' => $dup]];
        }
        try {
            $res = Db::tx(function () use ($o, $transfer, $admin) {
                $cur = Db::one('SELECT * FROM boost_orders WHERE id = ? FOR UPDATE', [$o['id']]);
                if (!in_array($cur['status'], ['awaiting_payment', 'expired'], true)) {
                    return ['ok' => false, 'error' => 'boost.err.already_done'];
                }
                Db::run(
                    "UPDATE boost_orders SET status = 'paid', transfer_ref = ?, decided_by = ?, decided_at = NOW(),
                        receipt_noted_at = COALESCE(receipt_noted_at, NOW()) WHERE id = ? AND status IN ('awaiting_payment','expired')",
                    [$transfer, $admin['id'], $o['id']]
                );
                // Début : maintenant, ou à la fin d'une campagne encore en cours du même projet au même emplacement.
                $start = Db::value(
                    'SELECT GREATEST(NOW(), COALESCE(MAX(ends_at), NOW())) FROM campaigns WHERE project_id = ? AND placement = ? AND cancelled_at IS NULL AND ends_at > NOW()',
                    [$cur['project_id'], $cur['placement']]
                );
                Db::insert(
                    'INSERT INTO campaigns (order_id, project_id, placement, starts_at, ends_at) VALUES (?, ?, ?, ?, ? + INTERVAL ? DAY)',
                    [$cur['id'], $cur['project_id'], $cur['placement'], $start, $start, (int) $cur['duration_days']]
                );
                return ['ok' => true];
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'boost.err.transfer_used', 'vars' => ['ref' => '?']];
            }
            throw $e;
        }
        if ($res['ok']) {
            Audit::log('payment.confirmed', 'order', (int) $o['id'], ['reference' => $o['reference'], 'transfer' => $transfer, 'price' => (int) $o['price_da'], 'name' => $o['project_name']]);
            self::notify($o['reference'], 'confirmed', '');
        }
        return $res;
    }

    public static function refuse(string $ref, string $reason, array $admin): array
    {
        $reason = trim(mb_substr($reason, 0, 255));
        if (mb_strlen($reason) < 5) {
            return ['ok' => false, 'error' => 'boost.err.reason'];
        }
        $o = self::findOrder($ref);
        if ($o === null) {
            return ['ok' => false, 'error' => 'mod.err.not_found'];
        }
        $n = Db::run(
            "UPDATE boost_orders SET status = 'refused', refusal_reason = ?, decided_by = ?, decided_at = NOW() WHERE id = ? AND status IN ('awaiting_payment','expired')",
            [$reason, $admin['id'], $o['id']]
        )->rowCount();
        if ($n !== 1) {
            return ['ok' => false, 'error' => 'boost.err.already_done'];
        }
        Audit::log('payment.refused', 'order', (int) $o['id'], ['reference' => $o['reference'], 'reason' => $reason, 'name' => $o['project_name']]);
        self::notify($o['reference'], 'refused', $reason);
        return ['ok' => true];
    }

    public static function cancelByDeveloper(string $ref, int $devId): bool
    {
        $n = Db::run("UPDATE boost_orders SET status = 'cancelled' WHERE reference = ? AND developer_id = ? AND status = 'awaiting_payment'", [$ref, $devId])->rowCount();
        if ($n === 1) {
            Audit::log('boost.cancelled', 'order', (int) Db::value('SELECT id FROM boost_orders WHERE reference = ?', [$ref]), ['reference' => $ref]);
        }
        return $n === 1;
    }

    public static function stopCampaign(int $campaignId, string $reason, array $admin): bool
    {
        $c = Db::one('SELECT c.*, o.reference FROM campaigns c JOIN boost_orders o ON o.id = c.order_id WHERE c.id = ?', [$campaignId]);
        if (!$c || $c['cancelled_at'] || strtotime($c['ends_at']) <= time() || mb_strlen(trim($reason)) < 5) {
            return false;
        }
        Db::run('UPDATE campaigns SET cancelled_at = NOW(), cancel_reason = ? WHERE id = ? AND cancelled_at IS NULL', [mb_substr(trim($reason), 0, 255), $campaignId]);
        Audit::log('campaign.stopped', 'order', (int) $c['order_id'], ['reference' => $c['reference'], 'reason' => $reason]);
        return true;
    }

    /** Projets sponsorisés en cours dans un emplacement (catégorie facultative pour la tête de catégorie). */
    public static function live(string $placement, ?string $categorySlug = null, int $limit = 8): array
    {
        $params = [$placement];
        $cat = '';
        if ($categorySlug !== null) {
            $cat = ' AND c.project_id IN (SELECT p2.id FROM projects p2 JOIN project_revisions r2 ON r2.id = p2.live_revision_id JOIN categories k ON k.id = r2.category_id WHERE k.slug = ?)';
            $params[] = $categorySlug;
        }
        // Rotation équitable : ordre différent chaque jour, stable dans la journée.
        $ids = Db::all(
            "SELECT c.project_id FROM campaigns c WHERE c.placement = ? AND c.cancelled_at IS NULL AND c.starts_at <= NOW() AND c.ends_at > NOW(){$cat}
             GROUP BY c.project_id ORDER BY MD5(CONCAT(c.project_id, CURDATE())) LIMIT {$limit}",
            $params
        );
        return Catalog::byIds(array_column($ids, 'project_id'));
    }

    /** Résultats d'une campagne : mesures pendant la période, comparées à la même durée juste avant. */
    public static function campaignResults(array $o): ?array
    {
        if (empty($o['starts_at'])) {
            return null;
        }
        $start = substr($o['starts_at'], 0, 10);
        $end = substr(min($o['cancelled_at'] ?: $o['ends_at'], $o['ends_at'], date('Y-m-d H:i:s')), 0, 10);
        $days = max(1, (int) round((strtotime($end) - strtotime($start)) / 86400) + 1);
        $sum = static fn(string $from, string $to) => Db::one(
            'SELECT COALESCE(SUM(views),0) views, COALESCE(SUM(favorites),0) favorites, COALESCE(SUM(clicks_web),0) web,
                    COALESCE(SUM(clicks_android),0) android, COALESCE(SUM(clicks_ios),0) ios
             FROM project_stats_daily WHERE project_id = ? AND day BETWEEN ? AND ?',
            [$o['project_id'], $from, $to]
        );
        return [
            'days' => $days,
            'during' => $sum($start, $end),
            'before' => $sum(date('Y-m-d', strtotime($start . " -{$days} day")), date('Y-m-d', strtotime($start . ' -1 day'))),
        ];
    }

    public static function notify(string $ref, string $event, string $note): void
    {
        $o = self::findOrder($ref);
        if ($o === null) {
            return;
        }
        $lang = isset(I18n::LANGS[$o['dev_lang']]) ? $o['dev_lang'] : 'fr';
        $vars = [
            'name' => $o['developer'], 'project' => $o['project_name'], 'ref' => $o['reference'], 'note' => $note,
            'offer' => self::offerName($o, $lang), 'amount' => I18n::number((int) $o['price_da']),
            'start' => $o['starts_at'] ? date('d/m/Y', strtotime($o['starts_at'])) : '', 'end' => $o['ends_at'] ? date('d/m/Y', strtotime($o['ends_at'])) : '',
            'link' => rtrim((string) App::config('base_url', ''), '/') . lurl('/dev/commandes/' . $o['reference'], [], $lang),
        ];
        Mailer::send($o['dev_email'], I18n::t('mail.boost.' . $event . '.subject', $vars, $lang), I18n::t('mail.boost.' . $event . '.body', $vars, $lang));
    }

    /** Synthèse pour l'administration. */
    public static function adminStats(): array
    {
        self::sweep();
        return [
            'to_check' => (int) Db::value("SELECT COUNT(*) FROM boost_orders WHERE status = 'awaiting_payment'"),
            'receipts' => (int) Db::value("SELECT COUNT(*) FROM boost_orders WHERE status = 'awaiting_payment' AND receipt_noted_at IS NOT NULL"),
            'active' => (int) Db::value('SELECT COUNT(*) FROM campaigns WHERE cancelled_at IS NULL AND starts_at <= NOW() AND ends_at > NOW()'),
            'ending' => (int) Db::value('SELECT COUNT(*) FROM campaigns WHERE cancelled_at IS NULL AND starts_at <= NOW() AND ends_at > NOW() AND ends_at < NOW() + INTERVAL 7 DAY'),
            'month_amount' => (int) Db::value("SELECT COALESCE(SUM(price_da),0) FROM boost_orders WHERE status = 'paid' AND decided_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"),
            'month_count' => (int) Db::value("SELECT COUNT(*) FROM boost_orders WHERE status = 'paid' AND decided_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"),
        ];
    }
}
