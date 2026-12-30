<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

abstract class BaseModel
{
    protected static string $table = '';

    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM ' . static::$table . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public static function deleteById(int $id): int
    {
        return Database::execute('DELETE FROM ' . static::$table . ' WHERE id = ?', [$id]);
    }

    public static function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM ' . static::$table . ' WHERE slug = ?';
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        return (bool) Database::fetchOne($sql . ' LIMIT 1', $params);
    }

    public static function uniqueSlug(string $baseText, ?int $excludeId = null): string
    {
        $base = slugify($baseText);
        $slug = $base;
        $i = 2;
        while (static::slugExists($slug, $excludeId)) {
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }
}

