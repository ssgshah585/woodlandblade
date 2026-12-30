<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Database;

class Setting extends BaseModel
{
    protected static string $table = 'site_settings';

    public static function getAllKeyValue(): array
    {
        $rows = Database::fetchAll('SELECT setting_key, setting_value FROM site_settings');
        $out = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = App::settings();
        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        self::setMany([$key => $value], $group);
    }

    public static function setMany(array $pairs, string $group = 'general'): void
    {
        $sql = 'INSERT INTO site_settings (setting_key, setting_value, setting_group, updated_at)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)';
        $now = gmdate('Y-m-d H:i:s');
        foreach ($pairs as $key => $val) {
            Database::execute($sql, [(string) $key, is_bool($val) ? ($val ? '1' : '0') : (string) $val, $group, $now]);
        }
        App::clearSettingsCache();
    }
}

