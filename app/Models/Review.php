<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Review extends BaseModel
{
    protected static string $table = 'product_reviews';

    public static function getApprovedForProduct(int $productId): array
    {
        return Database::fetchAll(
            'SELECT * FROM product_reviews WHERE product_id = ? AND status = "approved" ORDER BY is_verified_purchase DESC, created_at DESC',
            [$productId]
        );
    }

    public static function getApprovedHomepage(int $limit = 6): array
    {
        return Database::fetchAll(
            'SELECT r.*, p.name AS product_name, p.slug AS product_slug
             FROM product_reviews r
             JOIN products p ON p.id = r.product_id
             WHERE r.status = "approved" AND r.rating >= 4
             ORDER BY r.is_verified_purchase DESC, r.created_at DESC
             LIMIT ?',
            [$limit]
        );
    }
}

