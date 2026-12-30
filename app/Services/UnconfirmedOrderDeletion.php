<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Security;

final class UnconfirmedOrderDeletion
{
    // Shared by the list, detail view and locked POST. A status change cannot
    // turn an already confirmed order back into a deletable one.
    public const ELIGIBLE = <<<'SQL'
        o.order_status IN ('new', 'awaiting_payment', 'cancelled')
        AND o.payment_status IN ('awaiting_payment', 'payment_rejected')
        AND o.amount_paid = 0 AND o.paid_at IS NULL
        AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id
            AND (p.amount_received <> 0 OR p.verification_status NOT IN ('awaiting_payment', 'rejected')
                 OR (p.verification_status = 'awaiting_payment'
                     AND (p.verified_at IS NOT NULL OR NULLIF(p.transaction_reference, '') IS NOT NULL))))
        AND NOT EXISTS (SELECT 1 FROM payment_proofs pp WHERE pp.order_id = o.id)
        AND NOT EXISTS (SELECT 1 FROM refunds r WHERE r.order_id = o.id)
        AND NOT EXISTS (SELECT 1 FROM shipments s WHERE s.order_id = o.id)
        AND NOT EXISTS (SELECT 1 FROM custom_order_requests cr WHERE cr.order_id = o.id)
        AND NOT EXISTS (SELECT 1 FROM order_status_history h WHERE h.order_id = o.id
            AND (h.new_status IN ('payment_confirmed','processing','packed','shipped','delivered','payment_verified','partially_paid','refunded')
              OR h.old_status IN ('payment_confirmed','processing','packed','shipped','delivered','payment_verified','partially_paid','refunded')))
    SQL;

    private static function pinHash(): string
    {
        // The hash lives in the hosting account's private home, outside public_html.
        $path = dirname(base_path()) . '/woodland-order-delete.hash';
        return trim((string) @file_get_contents($path));
    }

    public static function enabled(): bool
    {
        return Security::adminHasPermission('sales.orders.manage')
            && password_get_info(self::pinHash())['algo'] !== null;
    }

    public static function eligible(int $id): bool
    {
        return (bool) Database::fetchColumn('SELECT 1 FROM orders o WHERE o.id = ? AND ' . self::ELIGIBLE, [$id]);
    }

    public static function delete(int $id, string $number, string $pin): string
    {
        $admin = (int) Session::get('admin_id');
        if (!$admin || !self::enabled()) {
            throw new \DomainException('Order deletion is unavailable for this account.');
        }

        // Commit failed attempts even when the PIN is incorrect. Serialize checks per admin.
        $error = Database::transaction(static function () use ($admin, $id, $pin) {
            if (!Database::fetchColumn('SELECT id FROM admins WHERE id = ? FOR UPDATE', [$admin])) {
                return 'Please sign in again.';
            }
            $failed = Database::fetchColumn(
                "SELECT COUNT(*) FROM admin_audit_logs WHERE admin_id = ? AND action = 'order.delete_pin_failed' AND created_at >= ?",
                [$admin, gmdate('Y-m-d H:i:s', time() - 900)]
            );
            if ((int) $failed >= 5) {
                return 'Too many incorrect PIN attempts. Try again in 15 minutes.';
            }
            if (!preg_match('/^[0-9]{4}$/D', $pin) || !password_verify($pin, self::pinHash())) {
                Database::insert("INSERT INTO admin_audit_logs (admin_id, action, entity_type, entity_id, created_at)
                    VALUES (?, 'order.delete_pin_failed', 'order', ?, ?)", [$admin, $id, gmdate('Y-m-d H:i:s')]);
                return 'Incorrect deletion PIN. The order was not deleted.';
            }
            return null;
        });
        if ($error !== null) {
            throw new \DomainException($error);
        }

        return Database::transaction(static function () use ($id, $number, $admin) {
            $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$order || $number !== $order['order_number']) {
                throw new \DomainException('Order not found. Refresh the orders list.');
            }
            Database::fetchAll('SELECT id FROM payments WHERE order_id = ? FOR UPDATE', [$id]);
            if (!self::eligible($id)) {
                throw new \DomainException('This order is no longer eligible for deletion.');
            }
            (new InventoryService())->releaseReservation($id, $admin, 'Unconfirmed order deleted: ' . $number);
            foreach (Database::fetchAll('SELECT coupon_id FROM coupon_redemptions WHERE order_id = ? FOR UPDATE', [$id]) as $use) {
                Database::execute('UPDATE coupons SET usage_count = usage_count - 1 WHERE id = ? AND usage_count > 0', [$use['coupon_id']]);
            }
            // Child rows are removed by the existing order foreign keys.
            if (Database::execute('DELETE FROM orders WHERE id = ?', [$id]) !== 1) {
                throw new \RuntimeException('Order deletion did not complete.');
            }
            Database::insert("INSERT INTO admin_audit_logs (admin_id, action, entity_type, entity_id, old_values_json, created_at)
                VALUES (?, 'order.deleted_unconfirmed', 'order', ?, ?, ?)", [
                $admin, $id, json_encode(['order_number' => $number, 'status' => $order['order_status']], JSON_THROW_ON_ERROR),
                gmdate('Y-m-d H:i:s'),
            ]);
            return $number;
        });
    }
}
