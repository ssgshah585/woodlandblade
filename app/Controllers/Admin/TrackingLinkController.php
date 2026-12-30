<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Libraries\SimpleQr;
use App\Models\TrackingLink;
use App\Services\AnalyticsService;
use App\Services\ProfitLossService;

class TrackingLinkController
{
    public function index(Request $request): void
    {
        $preset = (string) $request->query('preset', '30d');
        $range = ProfitLossService::resolveDateRange($preset, $request->query('start'), $request->query('end'));
        $links = (new AnalyticsService())->getTrackingLinkPerformance($range['start'], $range['end']);

        $campaigns = Database::fetchAll('SELECT * FROM marketing_campaigns WHERE is_archived = 0 ORDER BY id DESC');
        $products = Database::fetchAll('SELECT id, name, sku FROM products WHERE is_active = 1 AND is_archived = 0 ORDER BY name ASC');
        $categories = Database::fetchAll('SELECT id, name FROM categories WHERE is_active = 1 AND is_archived = 0 ORDER BY name ASC');
        $coupons = Database::fetchAll('SELECT id, code, name FROM coupons WHERE is_active = 1 ORDER BY code ASC');

        Response::html(View::render('admin/marketing/tracking_links', [
            'pageTitle' => 'Sales Tracking Links | Woodland Blade Admin',
            'activeNav' => 'tracking_links',
            'links' => $links,
            'campaigns' => $campaigns,
            'products' => $products,
            'categories' => $categories,
            'coupons' => $coupons,
            'preset' => $preset,
            'range' => $range,
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $slugInput = trim((string) $request->input('slug', ''));
        $platform = trim((string) $request->input('platform', 'Instagram'));
        $destType = (string) $request->input('destination_type', 'home');

        if ($name === '') {
            Session::flash('error', 'Link name is required.');
            Response::redirect('/admin/marketing/tracking-links');
            return;
        }

        $slug = TrackingLink::uniqueSlug($slugInput !== '' ? $slugInput : $name);
        $campaignId = !empty($request->input('campaign_id')) ? (int) $request->input('campaign_id') : null;
        if (!$campaignId && !empty($request->input('new_campaign_name'))) {
            $campaignId = (int) Database::insert(
                'INSERT INTO marketing_campaigns (name, platform, budget_amount, is_active, created_at, updated_at) VALUES (?, ?, ?, 1, ?, ?)',
                [trim((string) $request->input('new_campaign_name')), $platform, (float) $request->input('campaign_budget', 0), gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s')]
            );
        }

        $destId = null;
        if ($destType === 'product') {
            $destId = (int) $request->input('destination_product_id', 0) ?: null;
        } elseif ($destType === 'category') {
            $destId = (int) $request->input('destination_category_id', 0) ?: null;
        }

        $now = gmdate('Y-m-d H:i:s');
        $id = (int) Database::insert(
            'INSERT INTO tracking_links (campaign_id, name, slug, platform, destination_type, destination_id, destination_url, coupon_id, expires_at, is_active, is_demo, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?, ?)',
            [
                $campaignId,
                $name,
                $slug,
                $platform,
                $destType,
                $destId,
                trim((string) $request->input('destination_url', '')) ?: null,
                !empty($request->input('coupon_id')) ? (int) $request->input('coupon_id') : null,
                !empty($request->input('expires_at')) ? str_replace('T', ' ', (string) $request->input('expires_at')) : null,
                $now,
                $now,
            ]
        );

        Security::auditLog((int) Session::get('admin_id'), 'tracking_link.created', 'tracking_link', $id, null, ['slug' => $slug, 'platform' => $platform]);
        Session::flash('success', 'Sales tracking link created: ' . full_url('/r/' . $slug));
        Response::redirect('/admin/marketing/tracking-links');
    }

    public function detail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $link = Database::fetchOne(
            'SELECT tl.*, mc.name AS campaign_name, c.code AS coupon_code
             FROM tracking_links tl
             LEFT JOIN marketing_campaigns mc ON mc.id = tl.campaign_id
             LEFT JOIN coupons c ON c.id = tl.coupon_id
             WHERE tl.id = ?',
            [$id]
        );
        if (!$link) {
            Response::notFound();
            return;
        }

        $shortUrl = full_url('/r/' . $link['slug']);
        $qrSvg = SimpleQr::svg($shortUrl, 190);
        $attributedOrders = Database::fetchAll(
            'SELECT o.id, o.order_number, o.customer_name, o.grand_total, o.amount_paid, o.currency_code, o.payment_status, o.order_status, o.placed_at, o.paid_at, oa.click_timestamp
             FROM order_attributions oa
             JOIN orders o ON o.id = oa.order_id
             WHERE oa.tracking_link_id = ?
             ORDER BY o.placed_at DESC LIMIT 100',
            [$id]
        );
        $recentVisits = Database::fetchAll(
            'SELECT * FROM tracking_visits WHERE tracking_link_id = ? ORDER BY landed_at DESC LIMIT 50',
            [$id]
        );

        Response::html(View::render('admin/marketing/link_detail', [
            'pageTitle' => "Link Audit: {$link['name']} | Woodland Blade Admin",
            'activeNav' => 'tracking_links',
            'link' => $link,
            'shortUrl' => $shortUrl,
            'qrSvg' => $qrSvg,
            'attributedOrders' => $attributedOrders,
            'recentVisits' => $recentVisits,
        ], 'layouts/admin'));
    }

    public function qrDownload(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $link = TrackingLink::find($id);
        if (!$link) {
            Response::notFound();
            return;
        }
        $svg = SimpleQr::svg(full_url('/r/' . $link['slug']), 420);
        header('Content-Type: image/svg+xml');
        header('Content-Disposition: attachment; filename="qr-' . $link['slug'] . '.svg"');
        echo $svg;
    }

    public function toggle(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE tracking_links SET is_active = 1 - is_active WHERE id = ?', [$id]);
        Session::flash('success', 'Tracking link status updated.');
        Response::redirect('/admin/marketing/tracking-links');
    }

    public function archive(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE tracking_links SET is_archived = 1, is_active = 0 WHERE id = ?', [$id]);
        Session::flash('info', 'Tracking link archived (historical order attributions preserved).');
        Response::redirect('/admin/marketing/tracking-links');
    }

    public function campaignAnalytics(Request $request): void
    {
        $preset = (string) $request->query('preset', '30d');
        $range = ProfitLossService::resolveDateRange($preset, $request->query('start'), $request->query('end'));
        $links = (new AnalyticsService())->getTrackingLinkPerformance($range['start'], $range['end']);

        // Group by platform
        $byPlatform = [];
        foreach ($links as $l) {
            $plat = $l['platform'];
            if (!isset($byPlatform[$plat])) {
                $byPlatform[$plat] = ['platform' => $plat, 'clicks' => 0, 'orders' => 0, 'paid_orders' => 0, 'sales' => 0.0, 'profit' => 0.0];
            }
            $byPlatform[$plat]['clicks'] += $l['total_clicks'];
            $byPlatform[$plat]['orders'] += $l['orders_placed'];
            $byPlatform[$plat]['paid_orders'] += $l['paid_orders'];
            $byPlatform[$plat]['sales'] += $l['net_confirmed_sales'];
            $byPlatform[$plat]['profit'] += $l['estimated_profit'];
        }

        Response::html(View::render('admin/marketing/campaign_analytics', [
            'pageTitle' => 'Campaign Conversion & ROI | Woodland Blade Admin',
            'activeNav' => 'campaign_analytics',
            'links' => $links,
            'byPlatform' => array_values($byPlatform),
            'preset' => $preset,
            'range' => $range,
        ], 'layouts/admin'));
    }

    public function exportCsv(Request $request): void
    {
        $range = ProfitLossService::resolveDateRange((string) $request->query('preset', '30d'), $request->query('start'), $request->query('end'));
        $links = (new AnalyticsService())->getTrackingLinkPerformance($range['start'], $range['end']);
        $out = [];
        foreach ($links as $l) {
            $out[] = [
                $l['campaign_name'], $l['name'], $l['platform'], $l['short_url'],
                $l['total_clicks'], $l['unique_visitors'], $l['orders_placed'], $l['orders_awaiting_payment'],
                $l['paid_orders'], $l['gross_revenue'], $l['discounts'], $l['refunds'], $l['net_confirmed_sales'],
                $l['conversion_rate'] . '%', $l['aov'], $l['estimated_profit'],
            ];
        }
        Response::csv("campaign-link-performance-{$range['start']}.csv", [
            'Campaign', 'Link Name', 'Platform', 'URL', 'Total Clicks', 'Unique Visitors', 'Orders Placed',
            'Awaiting Payment', 'Paid Orders', 'Gross Revenue', 'Discounts', 'Refunds', 'Net Confirmed Sales',
            'Paid Conversion %', 'AOV', 'Est. Profit',
        ], $out);
    }
}

