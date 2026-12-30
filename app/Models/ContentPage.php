<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ContentPage extends BaseModel
{
    protected static string $table = 'content_pages';

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetchOne('SELECT * FROM content_pages WHERE slug = ? AND is_active = 1 LIMIT 1', [$slug]);
    }

    public static function getHomepageSections(): array
    {
        $rows = Database::fetchAll('SELECT * FROM homepage_sections ORDER BY display_order ASC, id ASC');
        $map = [];
        foreach ($rows as $r) {
            $r['extra'] = $r['extra_json'] ? (json_decode($r['extra_json'], true) ?: []) : [];
            $map[$r['section_key']] = $r;
        }
        return $map;
    }
}

