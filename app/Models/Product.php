<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Product extends BaseModel
{
    protected static string $table = 'products';

    public static function findBySlug(string $slug): ?array
    {
        $product = Database::fetchOne(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    sc.name AS subcategory_name, sc.slug AS subcategory_slug
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN categories sc ON sc.id = p.subcategory_id
             WHERE p.slug = ? AND p.is_active = 1 AND p.is_archived = 0 LIMIT 1',
            [$slug]
        );
        if (!$product) {
            return null;
        }
        return self::hydrate($product);
    }

    public static function findWithDetails(int $id): ?array
    {
        $product = Database::fetchOne(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? LIMIT 1',
            [$id]
        );
        return $product ? self::hydrate($product) : null;
    }

    public static function hydrate(array $product): array
    {
        $id = (int) $product['id'];
        $product['images'] = Database::fetchAll(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC, id ASC',
            [$id]
        );
        $product['primary_image'] = $product['images'][0]['image_path'] ?? 'assets/images/products/hunting-knife.jpg';
        $product['variants'] = Database::fetchAll(
            'SELECT * FROM product_variants WHERE product_id = ? AND is_active = 1 ORDER BY id ASC',
            [$id]
        );
        $product['attributes'] = Database::fetchAll(
            'SELECT * FROM product_attributes WHERE product_id = ? ORDER BY display_order ASC, id ASC',
            [$id]
        );
        $product['available_stock'] = max(0, (int) $product['stock_quantity'] - (int) $product['reserved_quantity']);
        $product['effective_price'] = product_effective_price($product);
        $product['discount_percent'] = product_discount_percent($product);
        return $product;
    }

    public static function catalogFilter(array $filters, int $page = 1, int $perPage = 12): array
    {
        $where = ['p.is_active = 1', 'p.is_archived = 0', 'c.is_active = 1', 'c.is_archived = 0'];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = '(p.category_id = ? OR p.subcategory_id = ?)';
            $params[] = (int) $filters['category_id'];
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.short_description LIKE ? OR p.blade_material LIKE ? OR p.handle_material LIKE ? OR p.tags LIKE ?)';
            array_push($params, $q, $q, $q, $q, $q, $q);
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $where[] = 'COALESCE(NULLIF(p.sale_price, 0), p.selling_price) >= ?';
            $params[] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $where[] = 'COALESCE(NULLIF(p.sale_price, 0), p.selling_price) <= ?';
            $params[] = (float) $filters['max_price'];
        }
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'in_stock') {
                $where[] = '(p.stock_quantity - p.reserved_quantity) > 0';
            } elseif ($filters['availability'] === 'low_stock') {
                $where[] = '(p.stock_quantity - p.reserved_quantity) BETWEEN 1 AND p.low_stock_threshold';
            }
        }
        if (!empty($filters['blade_type'])) {
            $where[] = 'p.blade_material LIKE ?';
            $params[] = '%' . $filters['blade_type'] . '%';
        }
        if (!empty($filters['handle_material'])) {
            $where[] = 'p.handle_material LIKE ?';
            $params[] = '%' . $filters['handle_material'] . '%';
        }
        if (!empty($filters['featured'])) {
            $where[] = 'p.is_featured = 1';
        }
        if (!empty($filters['bestseller'])) {
            $where[] = 'p.is_best_seller = 1';
        }
        if (!empty($filters['on_sale'])) {
            $where[] = 'p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.selling_price';
        }

        $whereSql = implode(' AND ', $where);
        $orderBy = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'effective_sort_price ASC, p.id DESC',
            'price_desc' => 'effective_sort_price DESC, p.id DESC',
            'popular' => 'p.view_count DESC, p.id DESC',
            'featured' => 'p.is_featured DESC, CASE WHEN p.featured_order > 0 THEN 0 ELSE 1 END, p.featured_order ASC, p.id DESC',
            'bestselling' => 'paid_units DESC, p.is_best_seller DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE {$whereSql}",
            $params
        );

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       COALESCE(NULLIF(p.sale_price, 0), p.selling_price) AS effective_sort_price,
                       (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS primary_image,
                       COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = p.id AND o.payment_status IN ('payment_verified','fully_paid','partially_paid') AND o.order_status NOT IN ('cancelled','refunded')), 0) AS paid_units
                FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT {$perPage} OFFSET {$offset}";

        $items = [];
        try {
            $items = Database::fetchAll($sql, $params);
        } catch (\PDOException $e) {
            // Graceful fallback if featured_order migration hasn't run yet on remote cPanel DB
            if (($filters['sort'] ?? 'newest') === 'featured' && str_contains($e->getMessage(), 'featured_order')) {
                $fallbackSql = str_replace(
                    'p.is_featured DESC, CASE WHEN p.featured_order > 0 THEN 0 ELSE 1 END, p.featured_order ASC, p.id DESC',
                    'p.is_featured DESC, p.id DESC',
                    $sql
                );
                $items = Database::fetchAll($fallbackSql, $params);
            } else {
                throw $e;
            }
        }
        foreach ($items as &$item) {
            $item['available_stock'] = max(0, (int) $item['stock_quantity'] - (int) $item['reserved_quantity']);
            $item['effective_price'] = product_effective_price($item);
            $item['discount_percent'] = product_discount_percent($item);
            $item['primary_image'] = $item['primary_image'] ?: 'assets/images/products/hunting-knife.jpg';
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function getFeatured(int $limit = 8): array
    {
        return self::catalogFilter(['featured' => true, 'sort' => 'featured'], 1, $limit)['items'];
    }

    public static function getBestSellers(int $limit = 8): array
    {
        // Calculated from real paid/verified orders first (100% MySQL 8 ONLY_FULL_GROUP_BY safe)
        $rows = Database::fetchAll(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    COALESCE(sales.sold_units, 0) AS sold_units,
                    (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS primary_image
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN (
                 SELECT oi.product_id, SUM(oi.quantity) AS sold_units
                 FROM order_items oi
                 JOIN orders o ON o.id = oi.order_id
                 WHERE oi.product_id IS NOT NULL
                   AND o.payment_status IN ('payment_verified', 'fully_paid', 'partially_paid')
                   AND o.order_status NOT IN ('cancelled', 'refunded')
                 GROUP BY oi.product_id
             ) sales ON sales.product_id = p.id
             WHERE p.is_active = 1 AND p.is_archived = 0
               AND (COALESCE(sales.sold_units, 0) > 0 OR p.is_best_seller = 1)
             ORDER BY sold_units DESC, p.is_best_seller DESC, p.id ASC
             LIMIT ?",
            [$limit]
        );
        foreach ($rows as &$r) {
            $r['available_stock'] = max(0, (int) $r['stock_quantity'] - (int) $r['reserved_quantity']);
            $r['effective_price'] = product_effective_price($r);
            $r['discount_percent'] = product_discount_percent($r);
            $r['primary_image'] = $r['primary_image'] ?: 'assets/images/products/hunting-knife.jpg';
        }
        return $rows;
    }

    public static function getNewArrivals(int $limit = 10): array
    {
        return self::catalogFilter(['sort' => 'newest'], 1, $limit)['items'];
    }

    public static function getRelated(int $categoryId, int $excludeId, int $limit = 4): array
    {
        $rows = Database::fetchAll(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS primary_image
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 AND p.is_archived = 0
             ORDER BY p.is_featured DESC, p.id DESC
             LIMIT ?",
            [$categoryId, $excludeId, $limit]
        );
        foreach ($rows as &$r) {
            $r['available_stock'] = max(0, (int) $r['stock_quantity'] - (int) $r['reserved_quantity']);
            $r['effective_price'] = product_effective_price($r);
            $r['discount_percent'] = product_discount_percent($r);
            $r['primary_image'] = $r['primary_image'] ?: 'assets/images/products/hunting-knife.jpg';
        }
        return $rows;
    }

    public static function getFilterOptions(): array
    {
        $blades = Database::fetchAll('SELECT DISTINCT blade_material FROM products WHERE blade_material IS NOT NULL AND blade_material != "" AND is_active = 1 AND is_archived = 0 ORDER BY blade_material ASC');
        $handles = Database::fetchAll('SELECT DISTINCT handle_material FROM products WHERE handle_material IS NOT NULL AND handle_material != "" AND is_active = 1 AND is_archived = 0 ORDER BY handle_material ASC');
        return [
            'blades' => array_column($blades, 'blade_material'),
            'handles' => array_column($handles, 'handle_material'),
        ];
    }
}

