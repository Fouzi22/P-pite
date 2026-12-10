<?php
declare(strict_types=1);

namespace Pepite;

use PDO;
use PDOStatement;
use Throwable;

final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = App::config('db');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int) ($c['port'] ?? 3306), $c['name']);
            self::$pdo = new PDO($dsn, $c['user'], $c['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            $offset = (new \DateTime('now'))->format('P');
            self::$pdo->exec("SET time_zone = '" . $offset . "'");
        }
        return self::$pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    /** Runs $fn inside a transaction and returns its result. */
    public static function tx(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            // Transaction déjà ouverte par l'appelant : on s'y joint.
            return $fn();
        }
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Migrations attendues par cette version du code et absentes de la base (oubli d'import dans phpMyAdmin). */
    public static function missingMigrations(): array
    {
        $expected = [];
        foreach (glob(PRIVATE_DIR . '/sql/migrations/*.sql') ?: [] as $f) {
            $expected[] = basename($f, '.sql');
        }
        try {
            $done = array_column(self::all('SELECT version FROM schema_migrations'), 'version');
        } catch (Throwable) {
            return $expected;
        }
        // Comparaison sur le numéro (001, 002…) : le nom enregistré par la migration 001 est plus court que son fichier.
        $doneNum = array_map(static fn($v) => substr((string) $v, 0, 3), $done);
        return array_values(array_filter($expected, static fn($f) => !in_array(substr($f, 0, 3), $doneNum, true)));
    }
}
