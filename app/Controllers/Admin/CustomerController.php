<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Customer;

class CustomerController
{
    public function index(Request $request): void
    {
        $q = trim((string) $request->query('q', ''));
        $where = $q !== '' ? 'WHERE c.full_name LIKE ? OR c.email LIKE ?' : '';
        $params = $q !== '' ? ["%{$q}%", "%{$q}%"] : [];

        $customers = Database::fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count,
                    (SELECT COALESCE(SUM(o.amount_paid), 0) FROM orders o WHERE o.customer_id = c.id AND o.order_status != 'cancelled') AS lifetime_paid
             FROM customers c
             {$where}
             ORDER BY c.created_at DESC LIMIT 200",
            $params
        );

        Response::html(View::render('admin/customers/index', [
            'pageTitle' => 'Customers | Woodland Blade Admin',
            'activeNav' => 'customers',
            'customers' => $customers,
            'q' => $q,
        ], 'layouts/admin'));
    }

    public function detail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $customer = Customer::find($id);
        if (!$customer) {
            Response::notFound();
            return;
        }
        unset($customer['password_hash']);
        Response::html(View::render('admin/customers/detail', [
            'pageTitle' => $customer['full_name'] . ' | Customer Profile',
            'activeNav' => 'customers',
            'customer' => $customer,
            'orders' => Customer::getOrders($id),
            'addresses' => Customer::getAddresses($id),
        ], 'layouts/admin'));
    }

    public function toggleActive(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE customers SET is_active = 1 - is_active WHERE id = ?', [$id]);
        Session::flash('success', 'Customer status updated.');
        Response::redirect('/admin/customers');
    }
}

