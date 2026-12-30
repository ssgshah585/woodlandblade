<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Order extends BaseModel
{
    protected static string $table = 'orders';

    public static function findByNumberAndToken(string $orderNumber, string $token): ?array
    {
        $order = Database::fetchOne(
            'SELECT * FROM orders WHERE order_number = ? AND tracking_token = ? LIMIT 1',
            [trim($orderNumber), trim($token)]
        );
        return $order ? self::hydrate($order) : null;
    }

    public static function findByNumberAndEmail(string $orderNumber, string $email): ?array
    {
        $order = Database::fetchOne(
            'SELECT * FROM orders WHERE order_number = ? AND LOWER(guest_email) = LOWER(?) LIMIT 1',
            [trim($orderNumber), trim($email)]
        );
        return $order ? self::hydrate($order) : null;
    }

    public static function findDetailed(int $id): ?array
    {
        $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? LIMIT 1', [$id]);
        return $order ? self::hydrate($order) : null;
    }

    public static function hydrate(array $order): array
    {
        $id = (int) $order['id'];
        $order['items'] = Database::fetchAll('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC', [$id]);
        $order['payments'] = Database::fetchAll(
            'SELECT p.*, b.bank_name, b.account_holder_name, b.account_number, b.iban, b.swift_bic, b.branch_name, b.instructions, a.full_name AS verified_by_name
             FROM payments p
             LEFT JOIN bank_accounts b ON b.id = p.bank_account_id
             LEFT JOIN admins a ON a.id = p.verified_by
             WHERE p.order_id = ? ORDER BY p.id DESC',
            [$id]
        );
        $order['proofs'] = Database::fetchAll('SELECT * FROM payment_proofs WHERE order_id = ? ORDER BY id DESC', [$id]);
        $order['shipments'] = Database::fetchAll('SELECT * FROM shipments WHERE order_id = ? ORDER BY id DESC', [$id]);
        $order['refunds'] = Database::fetchAll('SELECT * FROM refunds WHERE order_id = ? ORDER BY id DESC', [$id]);
        $order['history'] = Database::fetchAll(
            'SELECT h.*, a.full_name AS admin_name
             FROM order_status_history h
             LEFT JOIN admins a ON a.id = h.changed_by_admin_id
             WHERE h.order_id = ? ORDER BY h.created_at DESC, h.id DESC',
            [$id]
        );
        $order['attribution'] = Database::fetchOne('SELECT * FROM order_attributions WHERE order_id = ? LIMIT 1', [$id]);
        return $order;
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'WB-' . gmdate('ymd') . '-';
        $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        return $prefix . $rand;
    }
}

