<?php
declare(strict_types=1);

namespace Pepite;

/** Journal d'activité : changements de rôle, suspensions, paramètres, décisions, paiements. */
final class Audit
{
    public static function log(string $action, ?string $targetType = null, ?int $targetId = null, array $details = []): void
    {
        Db::run(
            'INSERT INTO audit_log (actor_id, action, target_type, target_id, details, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [Auth::id(), $action, $targetType, $targetId, $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null, App::clientIp()]
        );
    }
}
