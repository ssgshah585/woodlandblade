<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class SocialPlatform extends BaseModel
{
    protected static string $table = 'social_platforms';

    public static function getEnabled(): array
    {
        try {
            return Database::fetchAll(
                'SELECT * FROM social_platforms WHERE is_enabled = 1 AND url IS NOT NULL AND url != "" ORDER BY display_order ASC, id ASC'
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public static function allForAdmin(): array
    {
        return Database::fetchAll('SELECT * FROM social_platforms ORDER BY display_order ASC, id ASC');
    }
}

