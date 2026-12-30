<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Authoritative Financial Accounting & Profit & Loss Engine.
 *
 * Recognition Principles:
 * 1. Only payment-verified / paid orders (`paid_at IS NOT NULL`) qualify for Revenue & COGS recognition.
 *    Unpaid / unverified bank transfers are excluded from recognized revenue and reported separately as Pipeline.
 * 2. Historical order-item unit costs (`order_items.line_cost_total`) are used for COGS.
 *    If an order is refunded and items were restocked (`refunds.restock_items = 1`), COGS is proportionally reversed.
 * 3. Manufacturing / Inventory Acquisition expense category (`is_cogs_excluded = 1`) is explicitly excluded from
 *    Operating Expenses so inventory purchases are NEVER double-counted alongside COGS.
 * 4. Multi-currency records normalize to base USD via stored `exchange_rate_to_base` snapshot.
 */
class ProfitLossService
{
    public static function resolveDateRange(string $preset, ?string $startInput = null, ?string $endInput = null): array
    {
        $today = gmdate('Y-m-d');
        return match ($preset) {
            'today' => ['start' => $today, 'end' => $today, 'label' => 'Today'],
            'yesterday' => ['start' => gmdate('Y-m-d', strtotime('-1 day')), 'end' => gmdate('Y-m-d', strtotime('-1 day')), 'label' => 'Yesterday'],
            '7d' => ['start' => gmdate('Y-m-d', strtotime('-6 days')), 'end' => $today, 'label' => 'Last 7 Days'],
            '30d' => ['start' => gmdate('Y-m-d', strtotime('-29 days')), 'end' => $today, 'label' => 'Last 30 Days'],
            'this_month' => ['start' => gmdate('Y-m-01'), 'end' => $today, 'label' => 'This Month'],
            'last_month' => [
                'start' => gmdate('Y-m-01', strtotime('first day of last month')),
                'end' => gmdate('Y-m-t', strtotime('last month')),
                'label' => 'Last Month',
            ],
            'this_year' => ['start' => gmdate('Y-01-01'), 'end' => $today, 'label' => 'This Year'],
            'custom' => [
                'start' => ($startInput && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startInput)) ? $startInput : gmdate('Y-m-01'),
                'end' => ($endInput && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endInput)) ? $endInput : $today,
                'label' => 'Custom Range',
            ],
            default => ['start' => gmdate('Y-m-d', strtotime('-29 days')), 'end' => $today, 'label' => 'Last 30 Days'],
        };
    }

    public function generateStatement(string $startDate, string $endDate): array
    {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        // 1. Qualifying Payment-Verified Orders (by paid_at in period)
        $orderAgg = Database::fetchOne(
            "SELECT
                COUNT(*) AS verified_order_count,
                COALESCE(SUM(subtotal * exchange_rate_to_base), 0) AS gross_product_sales,
                COALESCE(SUM(discount_amount * exchange_rate_to_base), 0) AS total_discounts,
                COALESCE(SUM(shipping_amount * exchange_rate_to_base), 0) AS shipping_income,
                COALESCE(SUM(tax_amount * exchange_rate_to_base), 0) AS tax_collected,
                COALESCE(SUM(grand_total * exchange_rate_to_base), 0) AS total_order_value,
                COALESCE(SUM(amount_paid * exchange_rate_to_base), 0) AS total_collected_on_orders,
                COALESCE(SUM(balance_due * exchange_rate_to_base), 0) AS remaining_receivables
             FROM orders
             WHERE paid_at IS NOT NULL
               AND paid_at BETWEEN ? AND ?
               AND payment_status IN ('partially_paid', 'payment_verified', 'fully_paid', 'refunded')
               AND order_status != 'cancelled'",
            [$startDt, $endDt]
        );

        // 2. Actual Cash Collections from Verified Payment Transactions
        $cashCollected = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM(p.amount_received * o.exchange_rate_to_base), 0)
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             WHERE p.verification_status IN ('verified', 'partially_paid', 'refunded')
               AND p.verified_at BETWEEN ? AND ?",
            [$startDt, $endDt]
        );

        // 3. Pipeline Orders Awaiting Payment Verification (NOT counted as sales)
        $awaitingAgg = Database::fetchOne(
            "SELECT COUNT(*) AS count_awaiting, COALESCE(SUM(grand_total * exchange_rate_to_base), 0) AS amount_awaiting
             FROM orders
             WHERE placed_at BETWEEN ? AND ?
               AND payment_status IN ('awaiting_payment', 'payment_proof_submitted', 'verification_pending', 'payment_rejected')
               AND order_status != 'cancelled'",
            [$startDt, $endDt]
        );

        // 4. Refunds & Returned-Item COGS Reversal
        $refundAgg = Database::fetchOne(
            "SELECT
                COALESCE(SUM(r.refund_amount * o.exchange_rate_to_base), 0) AS total_refunds,
                COUNT(*) AS refund_count
             FROM refunds r
             JOIN orders o ON o.id = r.order_id
             WHERE r.refunded_at BETWEEN ? AND ?",
            [$startDt, $endDt]
        );

        // 5. Historical COGS on Verified Orders (with restocked full-refund COGS reversal)
        $grossCogs = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM(oi.line_cost_total * o.exchange_rate_to_base), 0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.paid_at IS NOT NULL
               AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid', 'payment_verified', 'fully_paid', 'refunded')
               AND o.order_status != 'cancelled'",
            [$startDt, $endDt]
        );

        $restockedCogsReversal = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM(
                CASE WHEN o.grand_total > 0
                     THEN ((SELECT COALESCE(SUM(oi.line_cost_total), 0) FROM order_items oi WHERE oi.order_id = o.id) * LEAST(1.0, r.refund_amount / o.grand_total) * o.exchange_rate_to_base)
                     ELSE 0
                END
             ), 0)
             FROM refunds r
             JOIN orders o ON o.id = r.order_id
             WHERE r.restock_items = 1
               AND r.refunded_at BETWEEN ? AND ?",
            [$startDt, $endDt]
        );
        $cogs = max(0.0, round($grossCogs - $restockedCogsReversal, 2));

        // 6. Operating Expenses by Category (Strictly excluding `is_cogs_excluded = 1` from P&L Operating Expenses)
        $expenseRows = Database::fetchAll(
            "SELECT ec.id, ec.name, ec.slug, ec.is_cogs_excluded,
                    COALESCE(SUM(e.amount * e.exchange_rate_to_base), 0) AS total_amount
             FROM expense_categories ec
             LEFT JOIN expenses e ON e.expense_category_id = ec.id AND e.expense_date BETWEEN ? AND ?
             GROUP BY ec.id, ec.name, ec.slug, ec.is_cogs_excluded, ec.display_order
             ORDER BY ec.display_order ASC",
            [$startDate, $endDate]
        );

        $operatingExpenseBreakdown = [];
        $operatingExpensesTotal = 0.0;
        $excludedInventoryAcquisition = 0.0;

        foreach ($expenseRows as $er) {
            $amt = round((float) $er['total_amount'], 2);
            if ((int) $er['is_cogs_excluded'] === 1) {
                $excludedInventoryAcquisition += $amt;
            } else {
                $operatingExpensesTotal += $amt;
                $operatingExpenseBreakdown[] = [
                    'category_id' => (int) $er['id'],
                    'name' => $er['name'],
                    'slug' => $er['slug'],
                    'amount' => $amt,
                ];
            }
        }

        // Actual Outbound Shipment Carrier Cost borne by business on verified orders (avoiding double-count with manual shipping expense category)
        $shipmentCosts = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM(s.shipping_cost_actual * o.exchange_rate_to_base), 0)
             FROM shipments s
             JOIN orders o ON o.id = s.order_id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.order_status != 'cancelled'",
            [$startDt, $endDt]
        );
        $shipmentCosts = round($shipmentCosts, 2);

        // 7. Financial Adjustments (Other Income, Bank Fees, Write-offs)
        $adjRows = Database::fetchAll(
            "SELECT adjustment_type, COALESCE(SUM(amount * exchange_rate_to_base), 0) AS total_amt
             FROM financial_adjustments
             WHERE adjustment_date BETWEEN ? AND ?
             GROUP BY adjustment_type",
            [$startDate, $endDate]
        );
        $otherIncome = 0.0;
        $bankFeesAdj = 0.0;
        $otherCostsAdj = 0.0;
        foreach ($adjRows as $ar) {
            $val = round((float) $ar['total_amt'], 2);
            if ($ar['adjustment_type'] === 'other_income') {
                $otherIncome += $val;
            } elseif ($ar['adjustment_type'] === 'bank_fee') {
                $bankFeesAdj += $val;
            } elseif (in_array($ar['adjustment_type'], ['write_off', 'other_cost'], true)) {
                $otherCostsAdj += $val;
            }
        }

        // Core Accounting Calculations
        $grossSales = round((float) $orderAgg['gross_product_sales'], 2);
        $discounts = round((float) $orderAgg['total_discounts'], 2);
        $refunds = round((float) $refundAgg['total_refunds'], 2);
        $netProductSales = round($grossSales - $discounts - $refunds, 2);

        $shippingIncome = round((float) $orderAgg['shipping_income'], 2);
        $netRevenue = round($netProductSales + $shippingIncome, 2);
        $grossProfit = round($netRevenue - $cogs, 2);
        $productGrossProfit = round($netProductSales - $cogs, 2);

        $totalOperatingExpenses = round($operatingExpensesTotal + $shipmentCosts + $bankFeesAdj, 2);
        $netProfit = round($grossProfit - $totalOperatingExpenses + $otherIncome - $otherCostsAdj, 2);

        $grossMarginPct = $netRevenue > 0 ? round(($grossProfit / $netRevenue) * 100, 2) : 0.0;
        $netMarginPct = $netRevenue > 0 ? round(($netProfit / $netRevenue) * 100, 2) : 0.0;

        return [
            'period' => ['start' => $startDate, 'end' => $endDate],
            'summary' => [
                'verified_orders' => (int) $orderAgg['verified_order_count'],
                'gross_sales' => $grossSales,
                'discounts' => $discounts,
                'refunds' => $refunds,
                'refund_count' => (int) $refundAgg['refund_count'],
                'net_product_sales' => $netProductSales,
                'shipping_income' => $shippingIncome,
                'tax_collected' => round((float) $orderAgg['tax_collected'], 2),
                'net_revenue' => $netRevenue,
                'cogs' => $cogs,
                'cogs_gross' => round($grossCogs, 2),
                'cogs_restock_reversal' => round($restockedCogsReversal, 2),
                'product_gross_profit' => $productGrossProfit,
                'gross_profit' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'shipment_carrier_costs' => $shipmentCosts,
                'manual_operating_expenses' => round($operatingExpensesTotal, 2),
                'bank_fees_adjustment' => round($bankFeesAdj, 2),
                'total_operating_expenses' => $totalOperatingExpenses,
                'other_income' => round($otherIncome, 2),
                'other_costs' => round($otherCostsAdj, 2),
                'net_profit' => $netProfit,
                'net_margin_pct' => $netMarginPct,
                'cash_collected' => round($cashCollected - $refunds, 2),
                'awaiting_orders_count' => (int) $awaitingAgg['count_awaiting'],
                'awaiting_orders_amount' => round((float) $awaitingAgg['amount_awaiting'], 2),
                'excluded_inventory_acquisition' => round($excludedInventoryAcquisition, 2),
            ],
            'expense_breakdown' => $operatingExpenseBreakdown,
        ];
    }

    public function getTimeSeries(string $startDate, string $endDate, string $granularity = 'day'): array
    {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';
        $fmt = $granularity === 'month' ? '%Y-%m' : '%Y-%m-%d';

        $revRows = Database::fetchAll(
            "SELECT DATE_FORMAT(o.paid_at, '{$fmt}') AS bucket,
                    COALESCE(SUM((o.subtotal - o.discount_amount + o.shipping_amount) * o.exchange_rate_to_base), 0) AS revenue,
                    COALESCE(SUM(COALESCE(item_costs.cost_total, 0) * o.exchange_rate_to_base), 0) AS cogs,
                    COUNT(*) AS order_count
             FROM orders o
             LEFT JOIN (
                 SELECT order_id, COALESCE(SUM(line_cost_total), 0) AS cost_total
                 FROM order_items
                 GROUP BY order_id
             ) item_costs ON item_costs.order_id = o.id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid', 'payment_verified', 'fully_paid', 'refunded')
               AND o.order_status != 'cancelled'
             GROUP BY bucket
             ORDER BY bucket ASC",
            [$startDt, $endDt]
        );

        $expRows = Database::fetchAll(
            "SELECT DATE_FORMAT(e.expense_date, '{$fmt}') AS bucket,
                    COALESCE(SUM(e.amount * e.exchange_rate_to_base), 0) AS expense_total
             FROM expenses e
             JOIN expense_categories ec ON ec.id = e.expense_category_id
             WHERE ec.is_cogs_excluded = 0 AND e.expense_date BETWEEN ? AND ?
             GROUP BY bucket",
            [$startDate, $endDate]
        );
        $expMap = [];
        foreach ($expRows as $er) {
            $expMap[$er['bucket']] = (float) $er['expense_total'];
        }

        $series = [];
        foreach ($revRows as $rr) {
            $b = $rr['bucket'];
            $rev = round((float) $rr['revenue'], 2);
            $cogs = round((float) $rr['cogs'], 2);
            $exp = round($expMap[$b] ?? 0.0, 2);
            $series[$b] = [
                'bucket' => $b,
                'revenue' => $rev,
                'gross_profit' => round($rev - $cogs, 2),
                'expenses' => $exp,
                'net_profit' => round($rev - $cogs - $exp, 2),
                'orders' => (int) $rr['order_count'],
            ];
        }
        return array_values($series);
    }

    public function getProductProfitability(string $startDate, string $endDate): array
    {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $rows = Database::fetchAll(
            "SELECT oi.product_id,
                    MAX(oi.product_name_snapshot) AS product_name,
                    MAX(oi.sku_snapshot) AS sku,
                    COALESCE(SUM(oi.quantity), 0) AS units_sold,
                    COALESCE(SUM(oi.line_total * o.exchange_rate_to_base), 0) AS gross_revenue,
                    COALESCE(SUM(oi.line_cost_total * o.exchange_rate_to_base), 0) AS total_cogs
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid', 'payment_verified', 'fully_paid', 'refunded')
               AND o.order_status != 'cancelled'
             GROUP BY oi.product_id
             ORDER BY (COALESCE(SUM(oi.line_total * o.exchange_rate_to_base), 0) - COALESCE(SUM(oi.line_cost_total * o.exchange_rate_to_base), 0)) DESC",
            [$startDt, $endDt]
        );

        foreach ($rows as &$r) {
            $rev = (float) $r['gross_revenue'];
            $cost = (float) $r['total_cogs'];
            $profit = round($rev - $cost, 2);
            $r['gross_revenue'] = round($rev, 2);
            $r['total_cogs'] = round($cost, 2);
            $r['gross_profit'] = $profit;
            $r['margin_pct'] = $rev > 0 ? round(($profit / $rev) * 100, 2) : 0.0;
        }
        return $rows;
    }

    public function getCategoryProfitability(string $startDate, string $endDate): array
    {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $rows = Database::fetchAll(
            "SELECT COALESCE(c.id, 0) AS category_id,
                    COALESCE(c.name, 'Uncategorized') AS category_name,
                    COALESCE(SUM(oi.quantity), 0) AS units_sold,
                    COALESCE(SUM(oi.line_total * o.exchange_rate_to_base), 0) AS revenue,
                    COALESCE(SUM(oi.line_cost_total * o.exchange_rate_to_base), 0) AS cogs
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid', 'payment_verified', 'fully_paid', 'refunded')
               AND o.order_status != 'cancelled'
             GROUP BY c.id, c.name
             ORDER BY revenue DESC",
            [$startDt, $endDt]
        );
        foreach ($rows as &$r) {
            $rev = round((float) $r['revenue'], 2);
            $cogs = round((float) $r['cogs'], 2);
            $r['revenue'] = $rev;
            $r['cogs'] = $cogs;
            $r['gross_profit'] = round($rev - $cogs, 2);
            $r['margin_pct'] = $rev > 0 ? round((($rev - $cogs) / $rev) * 100, 2) : 0.0;
        }
        return $rows;
    }

    public function getOrderProfitability(string $startDate, string $endDate, int $limit = 50): array
    {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $rows = Database::fetchAll(
            "SELECT o.id, o.order_number, o.customer_name, o.paid_at, o.payment_status,
                    (o.subtotal - o.discount_amount + o.shipping_amount) * o.exchange_rate_to_base AS net_revenue,
                    COALESCE((SELECT SUM(oi.line_cost_total) FROM order_items oi WHERE oi.order_id = o.id), 0) * o.exchange_rate_to_base AS cogs,
                    COALESCE((SELECT SUM(s.shipping_cost_actual) FROM shipments s WHERE s.order_id = o.id), 0) * o.exchange_rate_to_base AS ship_cost,
                    COALESCE((SELECT SUM(r.refund_amount) FROM refunds r WHERE r.order_id = o.id), 0) * o.exchange_rate_to_base AS refunds
             FROM orders o
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid', 'payment_verified', 'fully_paid', 'refunded')
               AND o.order_status != 'cancelled'
             ORDER BY o.paid_at DESC
             LIMIT ?",
            [$startDt, $endDt, $limit]
        );
        foreach ($rows as &$r) {
            $rev = round((float) $r['net_revenue'] - (float) $r['refunds'], 2);
            $cogs = round((float) $r['cogs'], 2);
            $ship = round((float) $r['ship_cost'], 2);
            $r['net_revenue'] = $rev;
            $r['cogs'] = $cogs;
            $r['ship_cost'] = $ship;
            $r['order_profit'] = round($rev - $cogs - $ship, 2);
        }
        return $rows;
    }
}
