<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\AnalyticsService;
use App\Services\DemoDataService;
use App\Services\ProfitLossService;

class DashboardController
{
    public function index(Request $request): void
    {
        $preset = (string) $request->query('preset', '30d');
        $range = ProfitLossService::resolveDateRange(
            $preset,
            $request->query('start'),
            $request->query('end')
        );

        $data = (new AnalyticsService())->getDashboardOverview($range['start'], $range['end']);
        $recentOrders = Database::fetchAll(
            'SELECT id, order_number, customer_name, grand_total, amount_paid, currency_code, payment_status, order_status, placed_at
             FROM orders ORDER BY placed_at DESC, id DESC LIMIT 8'
        );
        $lowStockProducts = Database::fetchAll(
            'SELECT id, name, sku, stock_quantity, reserved_quantity, low_stock_threshold
             FROM products WHERE is_active = 1 AND is_archived = 0 AND (stock_quantity - reserved_quantity) <= low_stock_threshold
             ORDER BY (stock_quantity - reserved_quantity) ASC LIMIT 6'
        );

        Response::html(View::render('admin/dashboard', [
            'pageTitle' => 'Executive Dashboard | Woodland Blade Admin',
            'activeNav' => 'dashboard',
            'preset' => $preset,
            'range' => $range,
            'overview' => $data,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
            'demoTotal' => DemoDataService::totalDemoFinancialCount(),
        ], 'layouts/admin'));
    }

    public function analytics(Request $request): void
    {
        $preset = (string) $request->query('preset', '30d');
        $range = ProfitLossService::resolveDateRange(
            $preset,
            $request->query('start'),
            $request->query('end')
        );

        $analytics = new AnalyticsService();
        $overview = $analytics->getDashboardOverview($range['start'], $range['end']);
        $monthlySeries = (new ProfitLossService())->getTimeSeries(gmdate('Y-01-01'), gmdate('Y-m-d'), 'month');

        Response::html(View::render('admin/analytics', [
            'pageTitle' => 'Commerce & Campaign Analytics | Woodland Blade Admin',
            'activeNav' => 'analytics',
            'preset' => $preset,
            'range' => $range,
            'overview' => $overview,
            'monthlySeries' => $monthlySeries,
        ], 'layouts/admin'));
    }
}

