<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Category extends BaseModel
{
    protected static string $table = 'categories';

    public static function getActiveTree(): array
    {
        $rows = Database::fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM products p WHERE (p.category_id = c.id OR p.subcategory_id = c.id) AND p.is_active = 1 AND p.is_archived = 0) AS product_count
             FROM categories c
             WHERE c.is_active = 1 AND c.is_archived = 0
             ORDER BY c.parent_id IS NOT NULL ASC, c.display_order ASC, c.name ASC'
        );

        $parents = [];
        $children = [];
        foreach ($rows as $r) {
            if ($r['parent_id'] === null) {
                $r['children'] = [];
                $parents[(int) $r['id']] = $r;
            } else {
                $children[] = $r;
            }
        }
        foreach ($children as $ch) {
            $pid = (int) $ch['parent_id'];
            if (isset($parents[$pid])) {
                $parents[$pid]['children'][] = $ch;
            }
        }
        return array_values($parents);
    }

    public static function getFeatured(): array
    {
        return Database::fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1 AND p.is_archived = 0) AS product_count
             FROM categories c
             WHERE c.parent_id IS NULL AND c.is_active = 1 AND c.is_archived = 0 AND c.is_featured = 1
             ORDER BY c.display_order ASC, c.id ASC'
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM categories WHERE slug = ? AND is_active = 1 AND is_archived = 0 LIMIT 1',
            [$slug]
        );
    }

    public static function allForAdmin(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '1=1' : 'c.is_archived = 0';
        return Database::fetchAll(
            "SELECT c.*, p.name AS parent_name,
                    (SELECT COUNT(*) FROM products pr WHERE (pr.category_id = c.id OR pr.subcategory_id = c.id) AND pr.is_archived = 0) AS product_count
             FROM categories c
             LEFT JOIN categories p ON p.id = c.parent_id
             WHERE {$where}
             ORDER BY c.parent_id IS NOT NULL ASC, c.display_order ASC, c.name ASC"
        );
    }
}

