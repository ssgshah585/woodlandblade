<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Article extends BaseModel
{
    protected static string $table = 'homepage_articles';

    public static function getActive(): array
    {
        try {
            return Database::fetchAll(
                'SELECT * FROM homepage_articles WHERE is_active = 1 ORDER BY display_order ASC, id ASC'
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public static function allForAdmin(): array
    {
        return Database::fetchAll(
            'SELECT * FROM homepage_articles ORDER BY display_order ASC, id DESC'
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM homepage_articles WHERE slug = ? AND is_active = 1 LIMIT 1',
            [$slug]
        );
    }
}

