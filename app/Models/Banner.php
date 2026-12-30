<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Banner extends BaseModel
{
    protected static string $table = 'announcement_banners';

    public static function getActiveForStorefront(): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = Database::fetchAll(
            'SELECT * FROM announcement_banners
             WHERE is_active = 1
               AND (starts_at IS NULL OR starts_at <= ?)
               AND (ends_at IS NULL OR ends_at >= ?)
             ORDER BY display_order ASC, id DESC',
            [$now, $now]
        );
        foreach ($rows as &$r) {
            $msgs = json_decode((string) $r['messages_json'], true);
            $r['messages'] = is_array($msgs) ? array_values(array_filter(array_map('trim', $msgs))) : [];
        }
        return $rows;
    }
}

