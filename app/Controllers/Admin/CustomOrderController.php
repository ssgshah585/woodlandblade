<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\CustomOrder;
use App\Services\CustomOrderService;

class CustomOrderController
{
    public function index(Request $request): void
    {
        $status = trim((string) $request->query('status', ''));
        $requests = CustomOrder::listForAdmin($status);

        Response::html(View::render('admin/custom_orders/index', [
            'pageTitle' => 'Custom Made Orders & Quotes | Woodland Blade Admin',
            'activeNav' => 'custom_orders',
            'requests' => $requests,
            'statusFilter' => $status,
            'pendingCount' => CustomOrder::countPending(),
        ], 'layouts/admin'));
    }

    public function detail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $req = CustomOrder::findDetailed($id);
        if (!$req) {
            Response::notFound();
            return;
        }
        $currencies = Database::fetchAll('SELECT currency_code, symbol FROM currency_rates WHERE is_active = 1 ORDER BY is_default DESC, currency_code ASC');

        Response::html(View::render('admin/custom_orders/detail', [
            'pageTitle' => "Custom Quote {$req['request_number']} | Woodland Blade Admin",
            'activeNav' => 'custom_orders',
            'req' => $req,
            'currencies' => $currencies,
        ], 'layouts/admin'));
    }

    public function sendQuote(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            $adminId = (int) Session::get('admin_id');
            $updated = (new CustomOrderService())->sendQuotation($id, $request->all(), $adminId);
            Session::flash('success', "Quotation (" . money($updated['quoted_total'], $updated['quoted_currency_code']) . ") issued & emailed to {$updated['email']}.");
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/custom-orders/' . $id);
    }

    public function cancel(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute(
            'UPDATE custom_order_requests SET status = "cancelled", updated_at = ? WHERE id = ? AND status != "accepted"',
            [gmdate('Y-m-d H:i:s'), $id]
        );
        Session::flash('info', 'Custom request cancelled.');
        Response::redirect('/admin/custom-orders/' . $id);
    }
}

