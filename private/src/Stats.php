<?php
declare(strict_types=1);

namespace Pepite;

/**
 * Mesures quotidiennes par projet : vues de fiche, ajouts aux favoris, départs vers le Web,
 * Google Play et l'App Store. Un départ vers une boutique n'est jamais présenté comme une installation.
 */
final class Stats
{
    private const FIELDS = ['views', 'favorites', 'clicks_web', 'clicks_android', 'clicks_ios'];

    public static function hit(int $projectId, string $field): void
    {
        if (!in_array($field, self::FIELDS, true)) {
            return;
        }
        Db::run(
            "INSERT INTO project_stats_daily (project_id, day, {$field}) VALUES (?, CURDATE(), 1)
             ON DUPLICATE KEY UPDATE {$field} = {$field} + 1",
            [$projectId]
        );
    }

    /** Robots, aperçus de liens et préchargements ne comptent pas. */
    public static function isBot(): bool
    {
        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|headless/', $ua)) {
            return true;
        }
        $purpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''));
        return str_contains($purpose, 'prefetch');
    }

    /** One view per visitor session, per project and per day; owners and staff are not counted. */
    public static function countView(array $p): void
    {
        if (self::isBot()) {
            return;
        }
        $u = Auth::user();
        if ($u && ((int) $u['id'] === (int) $p['owner_id'] || in_array($u['role'], ['moderator', 'admin'], true))) {
            return;
        }
        $key = date('Y-m-d') . ':' . $p['id'];
        if (!empty($_SESSION['_seen'][$key])) {
            return;
        }
        $_SESSION['_seen'] = array_filter($_SESSION['_seen'] ?? [], static fn($k) => str_starts_with((string) $k, date('Y-m-d')), ARRAY_FILTER_USE_KEY);
        $_SESSION['_seen'][$key] = 1;
        self::hit((int) $p['id'], 'views');
    }

    /** Top projects over the last N days with separate counters. */
    public static function top(int $days = 30, int $limit = 5): array
    {
        return Db::all(
            "SELECT s.project_id, SUM(s.views) views, SUM(s.favorites) favorites, SUM(s.clicks_web) web,
                    SUM(s.clicks_android) android, SUM(s.clicks_ios) ios
             FROM project_stats_daily s JOIN projects p ON p.id = s.project_id
             WHERE s.day > CURDATE() - INTERVAL ? DAY
             GROUP BY s.project_id ORDER BY views DESC LIMIT {$limit}",
            [$days]
        );
    }
}
