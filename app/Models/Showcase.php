<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Showcase extends BaseModel
{
    protected static string $table = 'hero_showcase_items';

    public static function getHeroProducts(int $limit = 10): array
    {
        try {
            $rows = Database::fetchAll(
                "SELECT h.id AS showcase_id, h.custom_label, h.display_order,
                        p.*, c.name AS category_name, c.slug AS category_slug,
                        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS primary_image
                 FROM hero_showcase_items h
                 JOIN products p ON p.id = h.product_id
                 JOIN categories c ON c.id = p.category_id
                 WHERE h.is_active = 1
                   AND p.is_active = 1
                   AND p.is_archived = 0
                   AND c.is_active = 1
                   AND c.is_archived = 0
                 ORDER BY h.display_order ASC, h.id ASC
                 LIMIT ?",
                [$limit]
            );
        } catch (\Throwable) {
            $rows = [];
        }

        if (empty($rows)) {
            $rows = Product::getFeatured(min(6, $limit));
            foreach ($rows as &$fb) {
                $fb['custom_label'] = null;
                $fb['display_category'] = $fb['category_name'] ?? 'Damascus Steel';
            }
            return $rows;
        }

        foreach ($rows as &$r) {
            $r['available_stock'] = max(0, (int) $r['stock_quantity'] - (int) $r['reserved_quantity']);
            $r['effective_price'] = product_effective_price($r);
            $r['discount_percent'] = product_discount_percent($r);
            $r['primary_image'] = $r['primary_image'] ?: 'assets/images/products/hunting-knife.jpg';
            $r['display_category'] = trim((string) ($r['custom_label'] ?? '')) ?: ($r['category_name'] ?? 'Damascus Steel');
        }
        return $rows;
    }

    public static function allForAdmin(): array
    {
        return Database::fetchAll(
            "SELECT h.*, p.name, p.slug, p.sku, p.selling_price, p.sale_price, p.is_active AS product_active,
                    c.name AS category_name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS primary_image
             FROM hero_showcase_items h
             JOIN products p ON p.id = h.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE p.is_archived = 0
             ORDER BY h.display_order ASC, h.id ASC"
        );
    }

    public static function candidateProducts(): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.name, p.sku, p.selling_price, p.is_featured, p.featured_order, c.name AS category_name,
                    (SELECT COUNT(*) FROM hero_showcase_items h WHERE h.product_id = p.id) AS in_showcase
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_archived = 0
             ORDER BY c.display_order ASC, p.name ASC"
        );
    }

    public static function featuredList(): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.name, p.sku, p.selling_price, p.sale_price, p.is_featured, p.featured_order,
                    c.name AS category_name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS primary_image
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_archived = 0
             ORDER BY p.is_featured DESC, CASE WHEN p.featured_order > 0 THEN 0 ELSE 1 END, p.featured_order ASC, p.id ASC"
        );
    }
}

