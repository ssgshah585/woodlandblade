<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class DemoDataService
{
    /**
     * Ordered strictly so child/dependent entities delete before parents cleanly.
     */
    private const SCOPES = [
        'orders' => [
            'label' => 'Demo Orders & Payments',
            'table' => 'orders',
            'note' => 'Removes sample orders (WB-DEMO-*) along with their items, bank payment records, proofs, shipments, refunds & tracking attributions. Real orders stay untouched.',
        ],
        'reviews' => [
            'label' => 'Demo Product Reviews',
            'table' => 'product_reviews',
            'note' => 'Removes sample seeded collector reviews marked as demo data. Verified customer reviews remain untouched.',
        ],
        'products' => [
            'label' => 'Demo Catalog Products',
            'table' => 'products',
            'note' => 'Removes sample Damascus blades, image links, variants, specs, 3D showcase slides & stock logs. Any live non-demo order snapshots stay preserved.',
        ],
        'bank_accounts' => [
            'label' => 'Demo Receiving Bank Accounts',
            'table' => 'bank_accounts',
            'note' => 'Removes sample placeholder bank accounts (SAMPLE ONLY) while preserving all real bank accounts you added.',
        ],
        'tracking_links' => [
            'label' => 'Demo Campaign Tracking Links',
            'table' => 'tracking_links',
            'note' => 'Removes seeded sample short-links and their click logs while preserving live order attribution history.',
        ],
        'expenses' => [
            'label' => 'Demo Accounting Expenses',
            'table' => 'expenses',
            'note' => 'Removes sample ledger expenses so Profit & Loss reflects only your real operating costs.',
        ],
        'articles' => [
            'label' => 'Demo Homepage Articles',
            'table' => 'homepage_articles',
            'note' => 'Removes starter showcase articles marked is_demo = 1 while keeping any articles you published.',
        ],
    ];

    public static function scopes(): array
    {
        return self::SCOPES;
    }

    private static function hasIsDemoColumn(string $table): bool
    {
        $cnt = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = "is_demo"',
            [$table]
        );
        return $cnt > 0;
    }

    /**
     * Returns live counts per demo-capable table so the admin can preview
     * what will be removed versus what live records remain protected.
     */
    public static function getSummary(): array
    {
        $summary = [];
        foreach (self::SCOPES as $key => $cfg) {
            $table = $cfg['table'];
            $row = Database::fetchOne(
                "SELECT
                    SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END) AS demo_count,
                    SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS live_count
                 FROM `{$table}`"
            );
            $summary[$key] = [
                'key' => $key,
                'label' => $cfg['label'],
                'table' => $table,
                'note' => $cfg['note'],
                'demo_count' => (int) ($row['demo_count'] ?? 0),
                'live_count' => (int) ($row['live_count'] ?? 0),
            ];
        }
        return $summary;
    }

    public static function totalDemoCount(): int
    {
        $sum = 0;
        foreach (self::getSummary() as $item) {
            $sum += $item['demo_count'];
        }
        return $sum;
    }

    /**
     * Detailed breakdown of demo transactional/financial data vs guaranteed preserved assets
     * for Settings -> Data Management -> Reset Demo Financial Data.
     */
    public static function getFinancialResetSummary(): array
    {
        $orders = Database::fetchOne(
            "SELECT
                SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END) AS demo_orders,
                SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS live_orders,
                COALESCE(SUM(CASE WHEN is_demo = 1 AND paid_at IS NOT NULL AND payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND order_status != 'cancelled'
                    THEN (subtotal - discount_amount + shipping_amount) * exchange_rate_to_base ELSE 0 END), 0) AS demo_verified_revenue,
                COALESCE(SUM(CASE WHEN is_demo = 1 AND order_status != 'cancelled' THEN balance_due * exchange_rate_to_base ELSE 0 END), 0) AS demo_outstanding_balance
             FROM orders"
        ) ?: [];

        $expenses = Database::fetchOne(
            "SELECT
                SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END) AS demo_expenses,
                SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS live_expenses,
                COALESCE(SUM(CASE WHEN is_demo = 1 THEN amount * exchange_rate_to_base ELSE 0 END), 0) AS demo_expenses_amount
             FROM expenses"
        ) ?: [];

        $demoOrderItems = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.is_demo = 1'
        );
        $demoPayments = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM payments p JOIN orders o ON o.id = p.order_id WHERE o.is_demo = 1'
        );
        $demoPaymentProofs = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM payment_proofs pp JOIN orders o ON o.id = pp.order_id WHERE o.is_demo = 1'
        );
        $demoRefunds = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM refunds r JOIN orders o ON o.id = r.order_id WHERE o.is_demo = 1'
        );
        $demoRefundAmount = (float) Database::fetchColumn(
            'SELECT COALESCE(SUM(r.refund_amount * o.exchange_rate_to_base), 0) FROM refunds r JOIN orders o ON o.id = r.order_id WHERE o.is_demo = 1'
        );
        $demoShipments = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM shipments s JOIN orders o ON o.id = s.order_id WHERE o.is_demo = 1'
        );
        $demoAttributions = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM order_attributions oa JOIN orders o ON o.id = oa.order_id WHERE o.is_demo = 1'
        );
        $demoCouponRedemptions = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM coupon_redemptions cr JOIN orders o ON o.id = cr.order_id WHERE o.is_demo = 1'
        );
        $demoInventoryMovements = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM inventory_movements im JOIN orders o ON o.id = im.order_id WHERE o.is_demo = 1'
        );

        $adjSql = self::hasIsDemoColumn('financial_adjustments')
            ? 'SELECT COUNT(*) FROM financial_adjustments fa LEFT JOIN orders o ON o.id = fa.order_id WHERE o.is_demo = 1 OR fa.is_demo = 1'
            : 'SELECT COUNT(*) FROM financial_adjustments fa JOIN orders o ON o.id = fa.order_id WHERE o.is_demo = 1';
        $demoAdjustments = (int) Database::fetchColumn($adjSql);

        $demoOrders = (int) ($orders['demo_orders'] ?? 0);
        $demoExpenses = (int) ($expenses['demo_expenses'] ?? 0);

        return [
            'demo_orders' => $demoOrders,
            'demo_verified_revenue' => round((float) ($orders['demo_verified_revenue'] ?? 0), 2),
            'demo_outstanding_balance' => round((float) ($orders['demo_outstanding_balance'] ?? 0), 2),
            'demo_order_items' => $demoOrderItems,
            'demo_payments' => $demoPayments,
            'demo_payment_proofs' => $demoPaymentProofs,
            'demo_refunds' => $demoRefunds,
            'demo_refund_amount' => round($demoRefundAmount, 2),
            'demo_shipments' => $demoShipments,
            'demo_attributions' => $demoAttributions,
            'demo_coupon_redemptions' => $demoCouponRedemptions,
            'demo_inventory_movements' => $demoInventoryMovements,
            'demo_adjustments' => $demoAdjustments,
            'demo_expenses' => $demoExpenses,
            'demo_expenses_amount' => round((float) ($expenses['demo_expenses_amount'] ?? 0), 2),
            'total_demo_financial_rows' => $demoOrders + $demoExpenses + $demoAdjustments,
            'live_orders' => (int) ($orders['live_orders'] ?? 0),
            'live_expenses' => (int) ($expenses['live_expenses'] ?? 0),
            'preserved_products' => (int) Database::fetchColumn('SELECT COUNT(*) FROM products'),
            'preserved_categories' => (int) Database::fetchColumn('SELECT COUNT(*) FROM categories'),
            'preserved_bank_accounts' => (int) Database::fetchColumn('SELECT COUNT(*) FROM bank_accounts'),
            'preserved_tracking_links' => (int) Database::fetchColumn('SELECT COUNT(*) FROM tracking_links'),
            'preserved_banners' => (int) Database::fetchColumn('SELECT COUNT(*) FROM announcement_banners'),
        ];
    }

    public static function totalDemoFinancialCount(): int
    {
        $orders = (int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE is_demo = 1');
        $expenses = (int) Database::fetchColumn('SELECT COUNT(*) FROM expenses WHERE is_demo = 1');
        $adjSql = self::hasIsDemoColumn('financial_adjustments')
            ? 'SELECT COUNT(*) FROM financial_adjustments fa LEFT JOIN orders o ON o.id = fa.order_id WHERE o.is_demo = 1 OR fa.is_demo = 1'
            : 'SELECT COUNT(*) FROM financial_adjustments fa JOIN orders o ON o.id = fa.order_id WHERE o.is_demo = 1';
        $adjustments = (int) Database::fetchColumn($adjSql);
        return $orders + $expenses + $adjustments;
    }

    /**
     * Allows admins to verify & tag existing orders/expenses as Demo vs Live before resetting
     * so legitimate transactions are never confused with test records.
     */
    public static function getIdentifiableFinancialRecords(int $limit = 50): array
    {
        $lim = max(5, min(200, $limit));
        $orders = Database::fetchAll(
            "SELECT id, order_number, customer_name, grand_total, currency_code, payment_status, order_status, placed_at, is_demo
             FROM orders
             ORDER BY is_demo DESC, id DESC
             LIMIT {$lim}"
        );
        $expenses = Database::fetchAll(
            "SELECT e.id, e.title, e.amount, e.currency_code, e.expense_date, e.is_demo, ec.name AS category_name
             FROM expenses e
             LEFT JOIN expense_categories ec ON ec.id = e.expense_category_id
             ORDER BY e.is_demo DESC, e.id DESC
             LIMIT {$lim}"
        );
        return [
            'orders' => $orders,
            'expenses' => $expenses,
        ];
    }

    public static function toggleRecordDemoFlag(string $entityType, int $id): array
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid record ID.');
        }
        $table = match ($entityType) {
            'order' => 'orders',
            'expense' => 'expenses',
            default => throw new \InvalidArgumentException('Unsupported record type for demo identification.'),
        };
        $row = Database::fetchOne("SELECT id, is_demo FROM `{$table}` WHERE id = ? LIMIT 1", [$id]);
        if (!$row) {
            throw new \RuntimeException('Record not found.');
        }
        $nextFlag = ((int) $row['is_demo']) === 1 ? 0 : 1;
        Database::execute("UPDATE `{$table}` SET is_demo = ? WHERE id = ?", [$nextFlag, $id]);
        return [
            'entity' => $entityType,
            'id' => $id,
            'is_demo' => $nextFlag,
        ];
    }

    /**
     * Securely resets ONLY demo transactional & financial records (orders.is_demo=1, their payments,
     * refunds, shipments, attributions, items, coupon redemptions, order stock movements, demo adjustments,
     * and expenses.is_demo=1) after creating a full SQL backup.
     *
     * STRICTLY PRESERVES: products, product images, variants, attributes, categories, banners,
     * animations, articles, tracking links, bank accounts, settings, admin accounts, and real orders.
     */
    public static function resetDemoFinancialData(bool $createBackup = true): array
    {
        $summaryBefore = self::getFinancialResetSummary();
        $backup = $createBackup ? DatabaseBackupService::createBackup('pre_financial_reset') : null;

        $deleted = [
            'orders' => 0,
            'order_items' => 0,
            'payments' => 0,
            'payment_proofs' => 0,
            'refunds' => 0,
            'shipments' => 0,
            'inventory_movements' => 0,
            'financial_adjustments' => 0,
            'expenses' => 0,
        ];
        $proofFilesToRemove = [];
        $adjHasDemo = self::hasIsDemoColumn('financial_adjustments');

        Database::transaction(function () use (&$deleted, &$proofFilesToRemove, $adjHasDemo, $summaryBefore): void {
            $demoOrderIds = array_map(
                'intval',
                Database::connection()->query('SELECT id FROM orders WHERE is_demo = 1')->fetchAll(\PDO::FETCH_COLUMN)
            );

            if (!empty($demoOrderIds)) {
                $inList = implode(',', $demoOrderIds);

                // Release reserved stock only on demo orders that currently hold a reservation (without touching real inventory totals)
                Database::execute(
                    "UPDATE products p
                     JOIN (
                         SELECT oi.product_id, SUM(oi.quantity) AS reserved_qty
                         FROM order_items oi
                         JOIN orders o ON o.id = oi.order_id
                         WHERE o.id IN ({$inList}) AND o.stock_reserved = 1 AND oi.product_id IS NOT NULL
                         GROUP BY oi.product_id
                     ) rel ON rel.product_id = p.id
                     SET p.reserved_quantity = CASE WHEN p.reserved_quantity > rel.reserved_qty THEN p.reserved_quantity - rel.reserved_qty ELSE 0 END"
                );

                // Collect protected proof file paths strictly tied to demo orders before cascade delete
                $proofRows = Database::fetchAll(
                    "SELECT file_path FROM payment_proofs WHERE order_id IN ({$inList})"
                );
                foreach ($proofRows as $pr) {
                    if (!empty($pr['file_path'])) {
                        $proofFilesToRemove[] = (string) $pr['file_path'];
                    }
                }

                // Clear dependent inventory movements and financial adjustments linked to demo orders
                $deleted['inventory_movements'] = Database::execute(
                    "DELETE FROM inventory_movements WHERE order_id IN ({$inList})"
                );
                $deleted['financial_adjustments'] = Database::execute(
                    "DELETE FROM financial_adjustments WHERE order_id IN ({$inList})"
                );

                $deleted['order_items'] = $summaryBefore['demo_order_items'];
                $deleted['payments'] = $summaryBefore['demo_payments'];
                $deleted['payment_proofs'] = $summaryBefore['demo_payment_proofs'];
                $deleted['refunds'] = $summaryBefore['demo_refunds'];
                $deleted['shipments'] = $summaryBefore['demo_shipments'];

                // Cascades order_items, payments, payment_proofs, refunds, shipments, order_status_history, order_attributions, coupon_redemptions
                $deleted['orders'] = Database::execute("DELETE FROM orders WHERE id IN ({$inList})");
            }

            if ($adjHasDemo) {
                $deleted['financial_adjustments'] += Database::execute('DELETE FROM financial_adjustments WHERE is_demo = 1');
            }

            $deleted['expenses'] = Database::execute('DELETE FROM expenses WHERE is_demo = 1');
        });

        // Clean up orphan proof files in protected storage only after commit succeeds
        foreach ($proofFilesToRemove as $relPath) {
            $abs = storage_path($relPath);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        $totalDeleted = $deleted['orders'] + $deleted['expenses'] + $deleted['financial_adjustments'];

        return [
            'backup' => $backup,
            'deleted' => $deleted,
            'total_deleted' => $totalDeleted,
            'preserved' => [
                'products' => $summaryBefore['preserved_products'],
                'categories' => $summaryBefore['preserved_categories'],
                'bank_accounts' => $summaryBefore['preserved_bank_accounts'],
                'tracking_links' => $summaryBefore['preserved_tracking_links'],
                'live_orders' => $summaryBefore['live_orders'],
                'live_expenses' => $summaryBefore['live_expenses'],
            ],
        ];
    }

    /**
     * Atomically deletes demonstration rows (is_demo = 1) for the given scopes
     * (or all scopes when $selectedScopes is null or includes 'all').
     *
     * @param string[]|null $selectedScopes
     * @return array{total_deleted: int, counts: array<string, int>}
     */
    public static function purge(?array $selectedScopes = null): array
    {
        $allKeys = array_keys(self::SCOPES);
        if ($selectedScopes === null || in_array('all', $selectedScopes, true)) {
            $targetKeys = $allKeys;
        } else {
            $requested = array_flip(array_intersect($selectedScopes, $allKeys));
            $targetKeys = array_values(array_filter($allKeys, static fn (string $k): bool => isset($requested[$k])));
        }

        if (empty($targetKeys)) {
            return ['total_deleted' => 0, 'counts' => []];
        }

        $counts = [];
        $totalDeleted = 0;

        Database::transaction(function () use ($targetKeys, &$counts, &$totalDeleted): void {
            foreach ($targetKeys as $key) {
                if ($key === 'orders') {
                    Database::execute(
                        'DELETE FROM inventory_movements WHERE order_id IN (SELECT id FROM orders WHERE is_demo = 1)'
                    );
                    Database::execute(
                        'DELETE FROM financial_adjustments WHERE order_id IN (SELECT id FROM orders WHERE is_demo = 1)'
                    );
                }
                $table = self::SCOPES[$key]['table'];
                $deleted = Database::execute("DELETE FROM `{$table}` WHERE is_demo = 1");
                $counts[$key] = $deleted;
                $totalDeleted += $deleted;
            }
        });

        return [
            'total_deleted' => $totalDeleted,
            'counts' => $counts,
        ];
    }
}
