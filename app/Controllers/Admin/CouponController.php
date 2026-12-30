<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class CouponController
{
    public function index(Request $request): void
    {
        $coupons = Database::fetchAll('SELECT * FROM coupons ORDER BY id DESC');
        $categories = Database::fetchAll('SELECT id, name FROM categories WHERE is_archived = 0 ORDER BY name ASC');
        $products = Database::fetchAll('SELECT id, name, sku FROM products WHERE is_archived = 0 ORDER BY name ASC');

        Response::html(View::render('admin/marketing/coupons', [
            'pageTitle' => 'Discounts & Coupons | Woodland Blade Admin',
            'activeNav' => 'coupons',
            'coupons' => $coupons,
            'categories' => $categories,
            'products' => $products,
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', (string) $request->input('code', '')));
        $name = trim((string) $request->input('name', ''));
        $val = (float) $request->input('discount_value', 0);

        if ($code === '' || $name === '' || $val <= 0) {
            Session::flash('error', 'Valid coupon code, title, and discount value are required.');
            Response::redirect('/admin/marketing/coupons');
            return;
        }
        if (Database::fetchOne('SELECT id FROM coupons WHERE code = ?', [$code])) {
            Session::flash('error', "Coupon code {$code} already exists.");
            Response::redirect('/admin/marketing/coupons');
            return;
        }

        $appliesTo = in_array($request->input('applies_to', 'all'), ['all', 'categories', 'products'], true)
            ? $request->input('applies_to')
            : 'all';
        $targetIds = array_map('intval', (array) $request->input('target_ids', []));

        $now = gmdate('Y-m-d H:i:s');
        Database::insert(
            'INSERT INTO coupons (code, name, discount_type, discount_value, min_order_amount, max_discount_amount, applies_to, target_ids_json, usage_limit, allow_stacking, starts_at, expires_at, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, 1, ?, ?)',
            [
                $code,
                $name,
                $request->input('discount_type', 'percentage') === 'fixed' ? 'fixed' : 'percentage',
                $val,
                max(0.0, (float) $request->input('min_order_amount', 0)),
                !empty($request->input('max_discount_amount')) ? (float) $request->input('max_discount_amount') : null,
                $appliesTo,
                json_encode($targetIds),
                !empty($request->input('usage_limit')) ? (int) $request->input('usage_limit') : null,
                !empty($request->input('starts_at')) ? str_replace('T', ' ', (string) $request->input('starts_at')) : null,
                !empty($request->input('expires_at')) ? str_replace('T', ' ', (string) $request->input('expires_at')) : null,
                $now,
                $now,
            ]
        );
        Session::flash('success', "Coupon {$code} created.");
        Response::redirect('/admin/marketing/coupons');
    }

    public function toggle(Request $request, array $params): void
    {
        Database::execute('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('success', 'Coupon status toggled.');
        Response::redirect('/admin/marketing/coupons');
    }

    public function delete(Request $request, array $params): void
    {
        Database::execute('DELETE FROM coupons WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Coupon removed.');
        Response::redirect('/admin/marketing/coupons');
    }

    public function newsletter(Request $request): void
    {
        $subscribers = Database::fetchAll('SELECT * FROM newsletter_subscribers ORDER BY created_at DESC LIMIT 500');
        Response::html(View::render('admin/marketing/newsletter', [
            'pageTitle' => 'Newsletter Subscribers | Woodland Blade Admin',
            'activeNav' => 'newsletter',
            'subscribers' => $subscribers,
        ], 'layouts/admin'));
    }

    public function exportNewsletterCsv(Request $request): void
    {
        $rows = Database::fetchAll('SELECT email, full_name, source, consent_given, is_active, created_at FROM newsletter_subscribers ORDER BY created_at DESC');
        $out = [];
        foreach ($rows as $r) {
            $out[] = [$r['email'], $r['full_name'], $r['source'], $r['consent_given'] ? 'Yes' : 'No', $r['is_active'] ? 'Active' : 'Unsubscribed', $r['created_at']];
        }
        Response::csv('woodland-blade-subscribers-' . gmdate('Y-m-d') . '.csv', ['Email', 'Name', 'Source', 'Consent', 'Status', 'Subscribed UTC'], $out);
    }
}

