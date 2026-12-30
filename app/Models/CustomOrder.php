<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CustomOrder extends BaseModel
{
    protected static string $table = 'custom_order_requests';

    public static function generateRequestNumber(): string
    {
        return 'WB-CUS-' . gmdate('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    }

    public static function findByToken(string $token): ?array
    {
        $row = Database::fetchOne(
            'SELECT c.*, o.order_number, o.tracking_token AS order_tracking_token, o.order_status, o.payment_status,
                    a.full_name AS quoted_by_name
             FROM custom_order_requests c
             LEFT JOIN orders o ON o.id = c.order_id
             LEFT JOIN admins a ON a.id = c.quoted_by_admin_id
             WHERE c.access_token = ? LIMIT 1',
            [trim($token)]
        );
        return $row ? self::hydrate($row) : null;
    }

    public static function findByNumberAndEmail(string $requestNumber, string $email): ?array
    {
        $row = Database::fetchOne(
            'SELECT c.*, o.order_number, o.tracking_token AS order_tracking_token, o.order_status, o.payment_status,
                    a.full_name AS quoted_by_name
             FROM custom_order_requests c
             LEFT JOIN orders o ON o.id = c.order_id
             LEFT JOIN admins a ON a.id = c.quoted_by_admin_id
             WHERE c.request_number = ? AND LOWER(c.email) = LOWER(?) LIMIT 1',
            [trim($requestNumber), trim($email)]
        );
        return $row ? self::hydrate($row) : null;
    }

    public static function findDetailed(int $id): ?array
    {
        $row = Database::fetchOne(
            'SELECT c.*, o.order_number, o.tracking_token AS order_tracking_token, o.order_status, o.payment_status,
                    o.grand_total AS order_grand_total, o.amount_paid AS order_amount_paid,
                    a.full_name AS quoted_by_name
             FROM custom_order_requests c
             LEFT JOIN orders o ON o.id = c.order_id
             LEFT JOIN admins a ON a.id = c.quoted_by_admin_id
             WHERE c.id = ? LIMIT 1',
            [$id]
        );
        return $row ? self::hydrate($row) : null;
    }

    public static function forCustomer(int $customerId, string $email): array
    {
        $rows = Database::fetchAll(
            'SELECT c.*, o.order_number, o.tracking_token AS order_tracking_token, o.order_status, o.payment_status
             FROM custom_order_requests c
             LEFT JOIN orders o ON o.id = c.order_id
             WHERE c.customer_id = ? OR LOWER(c.email) = LOWER(?)
             ORDER BY c.created_at DESC, c.id DESC',
            [$customerId, trim($email)]
        );
        return array_map([self::class, 'hydrate'], $rows);
    }

    public static function listForAdmin(string $status = ''): array
    {
        $where = '1=1';
        $params = [];
        if ($status !== '' && in_array($status, ['pending_review', 'quoted', 'accepted', 'declined', 'cancelled'], true)) {
            $where = 'c.status = ?';
            $params[] = $status;
        }
        $rows = Database::fetchAll(
            "SELECT c.*, o.order_number, o.payment_status
             FROM custom_order_requests c
             LEFT JOIN orders o ON o.id = c.order_id
             WHERE {$where}
             ORDER BY FIELD(c.status, 'pending_review', 'quoted', 'accepted', 'declined', 'cancelled'), c.created_at DESC",
            $params
        );
        return array_map([self::class, 'hydrate'], $rows);
    }

    public static function countPending(): int
    {
        return (int) Database::fetchColumn("SELECT COUNT(*) FROM custom_order_requests WHERE status = 'pending_review'");
    }

    private static function hydrate(array $row): array
    {
        $extra = json_decode((string) ($row['extra_images_json'] ?? '[]'), true);
        $row['extra_images'] = is_array($extra) ? array_values(array_filter($extra)) : [];
        return $row;
    }
}

