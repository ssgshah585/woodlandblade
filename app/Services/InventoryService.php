<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class InventoryService
{
    public function reserveForOrder(int $orderId, array $items): void
    {
        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $variantId = !empty($item['variant_id']) ? (int) $item['variant_id'] : null;
            $qty = (int) $item['quantity'];

            $product = Database::fetchOne(
                'SELECT id, name, stock_quantity, reserved_quantity FROM products WHERE id = ? AND is_active = 1 AND is_archived = 0 FOR UPDATE',
                [$productId]
            );
            if (!$product) {
                throw new \RuntimeException('One of the items in your order no longer exists.');
            }
            $available = (int) $product['stock_quantity'] - (int) $product['reserved_quantity'];
            if ($available < $qty) {
                throw new \RuntimeException("Insufficient stock for \"{$product['name']}\". Available: {$available}.");
            }

            if ($variantId) {
                $variant = Database::fetchOne(
                    'SELECT id, variant_name, stock_quantity FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1 FOR UPDATE',
                    [$variantId, $productId]
                );
                if (!$variant || (int) $variant['stock_quantity'] < $qty) {
                    throw new \RuntimeException("Insufficient stock for selected option of \"{$product['name']}\".");
                }
                Database::execute(
                    'UPDATE product_variants SET stock_quantity = stock_quantity - ? WHERE id = ?',
                    [$qty, $variantId]
                );
            }

            Database::execute(
                'UPDATE products SET reserved_quantity = reserved_quantity + ? WHERE id = ?',
                [$qty, $productId]
            );

            Database::insert(
                'INSERT INTO inventory_movements (product_id, variant_id, order_id, movement_type, quantity_delta, stock_before, stock_after, notes, created_at)
                 VALUES (?, ?, ?, "sale_reserve", ?, ?, ?, ?, ?)',
                [
                    $productId,
                    $variantId,
                    $orderId,
                    -$qty,
                    $available,
                    $available - $qty,
                    'Reserved upon advance-payment order placement',
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        }
    }

    public function commitReservation(int $orderId, ?int $adminId = null): void
    {
        $order = Database::fetchOne('SELECT id, stock_reserved FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$order || !(int) $order['stock_reserved']) {
            return;
        }
        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
        foreach ($items as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $productId = (int) $item['product_id'];
            $qty = (int) $item['quantity'];
            $product = Database::fetchOne('SELECT stock_quantity, reserved_quantity FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                continue;
            }
            $before = (int) $product['stock_quantity'];
            $newStock = max(0, $before - $qty);
            $newReserved = max(0, (int) $product['reserved_quantity'] - $qty);

            Database::execute(
                'UPDATE products SET stock_quantity = ?, reserved_quantity = ? WHERE id = ?',
                [$newStock, $newReserved, $productId]
            );

            Database::insert(
                'INSERT INTO inventory_movements (product_id, variant_id, order_id, admin_id, movement_type, quantity_delta, stock_before, stock_after, notes, created_at)
                 VALUES (?, ?, ?, ?, "sale_commit", ?, ?, ?, ?, ?)',
                [
                    $productId,
                    $item['variant_id'],
                    $orderId,
                    $adminId,
                    -$qty,
                    $before,
                    $newStock,
                    'Committed upon admin payment verification',
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        }
        Database::execute('UPDATE orders SET stock_reserved = 0 WHERE id = ?', [$orderId]);
    }

    public function releaseReservation(int $orderId, ?int $adminId = null, string $reason = 'Order cancelled'): void
    {
        $order = Database::fetchOne('SELECT id, stock_reserved FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$order || !(int) $order['stock_reserved']) {
            return;
        }
        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
        foreach ($items as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $productId = (int) $item['product_id'];
            $qty = (int) $item['quantity'];
            $product = Database::fetchOne('SELECT stock_quantity, reserved_quantity FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                continue;
            }
            $availBefore = (int) $product['stock_quantity'] - (int) $product['reserved_quantity'];
            $newReserved = max(0, (int) $product['reserved_quantity'] - $qty);
            Database::execute('UPDATE products SET reserved_quantity = ? WHERE id = ?', [$newReserved, $productId]);

            if (!empty($item['variant_id'])) {
                Database::execute('UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE id = ?', [$qty, (int) $item['variant_id']]);
            }

            Database::insert(
                'INSERT INTO inventory_movements (product_id, variant_id, order_id, admin_id, movement_type, quantity_delta, stock_before, stock_after, notes, created_at)
                 VALUES (?, ?, ?, ?, "release", ?, ?, ?, ?, ?)',
                [
                    $productId,
                    $item['variant_id'],
                    $orderId,
                    $adminId,
                    $qty,
                    $availBefore,
                    $availBefore + $qty,
                    $reason,
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        }
        Database::execute('UPDATE orders SET stock_reserved = 0 WHERE id = ?', [$orderId]);
    }

    public function restockReturn(int $orderId, ?int $adminId = null, string $reason = 'Refund restocked'): void
    {
        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
        foreach ($items as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $productId = (int) $item['product_id'];
            $qty = (int) $item['quantity'];
            $product = Database::fetchOne('SELECT stock_quantity FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                continue;
            }
            $before = (int) $product['stock_quantity'];
            $after = $before + $qty;
            Database::execute('UPDATE products SET stock_quantity = ? WHERE id = ?', [$after, $productId]);
            if (!empty($item['variant_id'])) {
                Database::execute('UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE id = ?', [$qty, (int) $item['variant_id']]);
            }
            Database::insert(
                'INSERT INTO inventory_movements (product_id, variant_id, order_id, admin_id, movement_type, quantity_delta, stock_before, stock_after, notes, created_at)
                 VALUES (?, ?, ?, ?, "return", ?, ?, ?, ?, ?)',
                [$productId, $item['variant_id'], $orderId, $adminId, $qty, $before, $after, $reason, gmdate('Y-m-d H:i:s')]
            );
        }
    }

    public function manualAdjust(int $productId, int $newStockQuantity, int $adminId, string $notes = 'Manual inventory adjustment'): void
    {
        Database::transaction(function () use ($productId, $newStockQuantity, $adminId, $notes) {
            $product = Database::fetchOne('SELECT stock_quantity FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                throw new \RuntimeException('Product not found.');
            }
            $before = (int) $product['stock_quantity'];
            $newStockQuantity = max(0, $newStockQuantity);
            $delta = $newStockQuantity - $before;
            Database::execute('UPDATE products SET stock_quantity = ? WHERE id = ?', [$newStockQuantity, $productId]);
            Database::insert(
                'INSERT INTO inventory_movements (product_id, admin_id, movement_type, quantity_delta, stock_before, stock_after, notes, created_at)
                 VALUES (?, ?, "adjustment", ?, ?, ?, ?, ?)',
                [$productId, $adminId, $delta, $before, $newStockQuantity, $notes, gmdate('Y-m-d H:i:s')]
            );
        });
    }
}

