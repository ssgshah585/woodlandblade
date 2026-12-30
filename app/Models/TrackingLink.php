<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class TrackingLink extends BaseModel
{
    protected static string $table = 'tracking_links';

    public static function findActiveBySlug(string $slug): ?array
    {
        $now = gmdate('Y-m-d H:i:s');
        return Database::fetchOne(
            'SELECT tl.*, mc.name AS campaign_name, c.code AS coupon_code
             FROM tracking_links tl
             LEFT JOIN marketing_campaigns mc ON mc.id = tl.campaign_id
             LEFT JOIN coupons c ON c.id = tl.coupon_id AND c.is_active = 1
             WHERE tl.slug = ? AND tl.is_active = 1 AND tl.is_archived = 0
               AND (tl.expires_at IS NULL OR tl.expires_at >= ?)
             LIMIT 1',
            [$slug, $now]
        );
    }

    public static function resolveDestinationUrl(array $link): string
    {
        $type = $link['destination_type'] ?? 'home';
        $destId = !empty($link['destination_id']) ? (int) $link['destination_id'] : null;

        if ($type === 'product' && $destId) {
            $slug = Database::fetchColumn('SELECT slug FROM products WHERE id = ? LIMIT 1', [$destId]);
            if ($slug) {
                return url('/product/' . $slug);
            }
        }
        if ($type === 'category' && $destId) {
            $slug = Database::fetchColumn('SELECT slug FROM categories WHERE id = ? LIMIT 1', [$destId]);
            if ($slug) {
                return url('/category/' . $slug);
            }
        }
        if ($type === 'shop') {
            return url('/shop');
        }
        if ($type === 'custom' && !empty($link['destination_url'])) {
            $custom = (string) $link['destination_url'];
            return str_starts_with($custom, 'http') ? $custom : url($custom);
        }
        return url('/');
    }
}

