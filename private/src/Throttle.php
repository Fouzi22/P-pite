<?php
declare(strict_types=1);

namespace Pepite;

/** Simple rate limiting backed by the `throttle` table. */
final class Throttle
{
    private static function key(string $value): string
    {
        return hash('sha256', mb_strtolower(trim($value)));
    }

    public static function hit(string $bucket, string $value): void
    {
        Db::run('INSERT INTO throttle (bucket, key_hash, created_at) VALUES (?, ?, NOW())', [$bucket, self::key($value)]);
        if (random_int(1, 50) === 1) {
            Db::run('DELETE FROM throttle WHERE created_at < (NOW() - INTERVAL 2 DAY)');
        }
    }

    public static function tooMany(string $bucket, string $value, int $max, int $windowSeconds): bool
    {
        $n = (int) Db::value(
            'SELECT COUNT(*) FROM throttle WHERE bucket = ? AND key_hash = ? AND created_at > (NOW() - INTERVAL ? SECOND)',
            [$bucket, self::key($value), $windowSeconds]
        );
        return $n >= $max;
    }

    public static function clear(string $bucket, string $value): void
    {
        Db::run('DELETE FROM throttle WHERE bucket = ? AND key_hash = ?', [$bucket, self::key($value)]);
    }
}
