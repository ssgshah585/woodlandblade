<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Customer extends BaseModel
{
    protected static string $table = 'customers';

    public static function findByEmail(string $email): ?array
    {
        return Database::fetchOne('SELECT * FROM customers WHERE LOWER(email) = LOWER(?) LIMIT 1', [trim($email)]);
    }

    public static function getAddresses(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC',
            [$customerId]
        );
    }

    public static function getOrders(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
             FROM orders o WHERE o.customer_id = ? ORDER BY o.placed_at DESC, o.id DESC',
            [$customerId]
        );
    }
}

