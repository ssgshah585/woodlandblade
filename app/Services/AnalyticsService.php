<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class AnalyticsService
{
    public function getDashboardOverview(string $startDate, string $endDate): array
    {
        $pnl = (new ProfitLossService())->generateStatement($startDate, $endDate);
        $s = $pnl['summary'];

        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $totalOrders = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM orders WHERE placed_at BETWEEN ? AND ?',
            [$startDt, $endDt]
        );
        $pendingOrders = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM orders WHERE order_status IN ("new","awaiting_payment","payment_under_review","payment_confirmed","processing","packed")'
        );
        $ordersNeedingVerification = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM orders WHERE payment_status IN ("payment_proof_submitted","verification_pending") AND order_status != "cancelled"'
        );
        $productsSold = (int) Database::fetchColumn(
            "SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND o.order_status != 'cancelled'",
            [$startDt, $endDt]
        );
        $totalCustomers = (int) Database::fetchColumn('SELECT COUNT(*) FROM customers');
        $inventoryStats = Database::fetchOne(
            'SELECT COALESCE(SUM((stock_quantity - reserved_quantity) * cost_price), 0) AS cost_value,
                    COALESCE(SUM((stock_quantity - reserved_quantity) * selling_price), 0) AS retail_value,
                    SUM(CASE WHEN (stock_quantity - reserved_quantity) <= low_stock_threshold THEN 1 ELSE 0 END) AS low_stock_count
             FROM products WHERE is_active = 1 AND is_archived = 0'
        );

        // Campaign-attributed verified sales in period
        $campaignSales = (float) Database::fetchColumn(
            "SELECT COALESCE(SUM((o.subtotal - o.discount_amount + o.shipping_amount) * o.exchange_rate_to_base), 0)
             FROM order_attributions oa
             JOIN orders o ON o.id = oa.order_id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded')
               AND o.order_status != 'cancelled'",
            [$startDt, $endDt]
        );

        $linkClicks = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM tracking_visits WHERE is_bot = 0 AND landed_at BETWEEN ? AND ?',
            [$startDt, $endDt]
        );
        $linkPaidOrders = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM order_attributions oa JOIN orders o ON o.id = oa.order_id
             WHERE o.paid_at IS NOT NULL AND o.paid_at BETWEEN ? AND ?
               AND o.payment_status IN ('partially_paid','payment_verified','fully_paid') AND o.order_status != 'cancelled'",
            [$startDt, $endDt]
        );
        $conversionRate = $linkClicks > 0 ? round(($linkPaidOrders / $linkClicks) * 100, 2) : null;

        $orderStatusDist = Database::fetchAll(
            'SELECT order_status, COUNT(*) AS cnt FROM orders WHERE placed_at BETWEEN ? AND ? GROUP BY order_status',
            [$startDt, $endDt]
        );

        $topProducts = (new ProfitLossService())->getProductProfitability($startDate, $endDate);
        $topCategories = (new ProfitLossService())->getCategoryProfitability($startDate, $endDate);
        $campaignPerf = $this->getTrackingLinkPerformance($startDate, $endDate);

        return [
            'kpis' => [
                'gross_sales' => $s['gross_sales'],
                'verified_revenue' => $s['net_revenue'],
                'awaiting_revenue' => $s['awaiting_orders_amount'],
                'total_orders' => $totalOrders,
                'pending_orders' => $pendingOrders,
                'verification_queue' => $ordersNeedingVerification,
                'products_sold' => $productsSold,
                'total_customers' => $totalCustomers,
                'inventory_cost_value' => round((float) ($inventoryStats['cost_value'] ?? 0), 2),
                'inventory_retail_value' => round((float) ($inventoryStats['retail_value'] ?? 0), 2),
                'low_stock_count' => (int) ($inventoryStats['low_stock_count'] ?? 0),
                'gross_profit' => $s['gross_profit'],
                'net_profit' => $s['net_profit'],
                'total_expenses' => $s['total_operating_expenses'],
                'refunds' => $s['refunds'],
                'campaign_sales' => round($campaignSales, 2),
                'campaign_conversion_rate' => $conversionRate,
            ],
            'pnl' => $pnl,
            'series' => (new ProfitLossService())->getTimeSeries($startDate, $endDate, 'day'),
            'status_distribution' => $orderStatusDist,
            'top_products' => array_slice($topProducts, 0, 8),
            'sales_by_category' => $topCategories,
            'campaign_performance' => array_slice($campaignPerf, 0, 8),
        ];
    }

    /**
     * Campaign Tracking Link Analytics — Strictly separates total placed orders vs. payment-verified orders.
     */
    public function getTrackingLinkPerformance(string $startDate, string $endDate): array
    {
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $links = Database::fetchAll(
            "SELECT tl.*, mc.name AS campaign_name, mc.budget_amount AS campaign_budget, c.code AS coupon_code
             FROM tracking_links tl
             LEFT JOIN marketing_campaigns mc ON mc.id = tl.campaign_id
             LEFT JOIN coupons c ON c.id = tl.coupon_id
             WHERE tl.is_archived = 0
             ORDER BY tl.id DESC"
        );

        $results = [];
        foreach ($links as $link) {
            $linkId = (int) $link['id'];

            $visitStats = Database::fetchOne(
                'SELECT COUNT(*) AS total_clicks, COUNT(DISTINCT visitor_hash) AS unique_visitors
                 FROM tracking_visits
                 WHERE tracking_link_id = ? AND is_bot = 0 AND landed_at BETWEEN ? AND ?',
                [$linkId, $startDt, $endDt]
            );

            $orderStats = Database::fetchOne(
                "SELECT
                    COUNT(*) AS orders_placed,
                    SUM(CASE WHEN o.payment_status IN ('awaiting_payment','payment_proof_submitted','verification_pending','payment_rejected') AND o.order_status != 'cancelled' THEN 1 ELSE 0 END) AS orders_awaiting_payment,
                    SUM(CASE WHEN o.paid_at IS NOT NULL AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND o.order_status != 'cancelled' THEN 1 ELSE 0 END) AS paid_orders,
                    COALESCE(SUM(CASE WHEN o.paid_at IS NOT NULL AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND o.order_status != 'cancelled' THEN o.subtotal * o.exchange_rate_to_base ELSE 0 END), 0) AS gross_revenue,
                    COALESCE(SUM(CASE WHEN o.paid_at IS NOT NULL AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND o.order_status != 'cancelled' THEN o.discount_amount * o.exchange_rate_to_base ELSE 0 END), 0) AS discounts,
                    COALESCE(SUM(CASE WHEN o.paid_at IS NOT NULL AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND o.order_status != 'cancelled' THEN o.shipping_amount * o.exchange_rate_to_base ELSE 0 END), 0) AS shipping_rev,
                    COALESCE(SUM(CASE WHEN o.paid_at IS NOT NULL AND o.payment_status IN ('partially_paid','payment_verified','fully_paid','refunded') AND o.order_status != 'cancelled'
                        THEN (SELECT COALESCE(SUM(oi.line_cost_total), 0) FROM order_items oi WHERE oi.order_id = o.id) * o.exchange_rate_to_base ELSE 0 END), 0) AS cogs,
                    COALESCE(SUM((SELECT COALESCE(SUM(r.refund_amount), 0) FROM refunds r WHERE r.order_id = o.id) * o.exchange_rate_to_base), 0) AS refunds
                 FROM order_attributions oa
                 JOIN orders o ON o.id = oa.order_id
                 WHERE oa.tracking_link_id = ? AND o.placed_at BETWEEN ? AND ?",
                [$linkId, $startDt, $endDt]
            );

            $clicks = (int) ($visitStats['total_clicks'] ?? 0);
            $paidOrders = (int) ($orderStats['paid_orders'] ?? 0);
            $grossRev = round((float) ($orderStats['gross_revenue'] ?? 0), 2);
            $discounts = round((float) ($orderStats['discounts'] ?? 0), 2);
            $refunds = round((float) ($orderStats['refunds'] ?? 0), 2);
            $netConfirmedSales = round($grossRev - $discounts - $refunds + (float) ($orderStats['shipping_rev'] ?? 0), 2);
            $cogs = round((float) ($orderStats['cogs'] ?? 0), 2);

            $campaignExpense = 0.0;
            if (!empty($link['campaign_id'])) {
                $campaignExpense = (float) Database::fetchColumn(
                    'SELECT COALESCE(SUM(amount * exchange_rate_to_base), 0) FROM expenses WHERE marketing_campaign_id = ? AND expense_date BETWEEN ? AND ?',
                    [(int) $link['campaign_id'], $startDate, $endDate]
                );
            }

            $results[] = [
                'id' => $linkId,
                'name' => $link['name'],
                'slug' => $link['slug'],
                'platform' => $link['platform'],
                'campaign_id' => $link['campaign_id'],
                'campaign_name' => $link['campaign_name'] ?: $link['name'],
                'coupon_code' => $link['coupon_code'],
                'is_active' => (int) $link['is_active'],
                'expires_at' => $link['expires_at'],
                'short_url' => full_url('/r/' . $link['slug']),
                'total_clicks' => $clicks,
                'unique_visitors' => (int) ($visitStats['unique_visitors'] ?? 0),
                'orders_placed' => (int) ($orderStats['orders_placed'] ?? 0),
                'orders_awaiting_payment' => (int) ($orderStats['orders_awaiting_payment'] ?? 0),
                'paid_orders' => $paidOrders,
                'gross_revenue' => $grossRev,
                'discounts' => $discounts,
                'refunds' => $refunds,
                'net_confirmed_sales' => $netConfirmedSales,
                'conversion_rate' => $clicks > 0 ? round(($paidOrders / $clicks) * 100, 2) : 0.0,
                'aov' => $paidOrders > 0 ? round($netConfirmedSales / $paidOrders, 2) : 0.0,
                'cogs' => $cogs,
                'campaign_expense' => round($campaignExpense, 2),
                'estimated_profit' => round($netConfirmedSales - $cogs - $campaignExpense, 2),
            ];
        }

        return $results;
    }
}

