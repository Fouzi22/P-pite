<?php
declare(strict_types=1);

namespace Pepite;

final class Settings
{
    /** Editable settings and their defaults. */
    public const KEYS = [
        'site_name' => 'Pépite',
        'contact_email' => '',
        'receipt_email' => '',
        'ccp_holder_last_name' => '',
        'ccp_holder_first_name' => '',
        'ccp_rib' => '',
        'order_expiry_days' => '7',
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                $rows = Db::all('SELECT name, value FROM settings');
            } catch (\Throwable) {
                return self::KEYS;
            }
            self::$cache = self::KEYS;
            foreach ($rows as $r) {
                if (array_key_exists($r['name'], self::KEYS)) {
                    self::$cache[$r['name']] = (string) $r['value'];
                }
            }
        }
        return self::$cache;
    }

    public static function get(string $name): string
    {
        return self::all()[$name] ?? '';
    }

    /** @return string[] names that changed */
    public static function save(array $values): array
    {
        $current = self::all();
        $changed = [];
        foreach ($values as $name => $value) {
            if (!array_key_exists($name, self::KEYS) || $current[$name] === (string) $value) {
                continue;
            }
            Db::run(
                'INSERT INTO settings (name, value, updated_at, updated_by) VALUES (?, ?, NOW(), ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = NOW(), updated_by = VALUES(updated_by)',
                [$name, (string) $value, Auth::id()]
            );
            $changed[] = $name;
        }
        self::$cache = null;
        return $changed;
    }
}
