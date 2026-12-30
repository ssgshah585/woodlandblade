<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\BankAccount;
use App\Models\Order;

class TrackingController
{
    public function index(Request $request): void
    {
        $orderNum = trim((string) $request->query('order', $request->input('order_number', '')));
        $token = trim((string) $request->query('token', ''));
        $email = trim((string) $request->input('email', ''));

        $order = null;
        $lookupError = null;

        if ($orderNum !== '' && $token !== '') {
            $order = Order::findByNumberAndToken($orderNum, $token);
            if (!$order) {
                $lookupError = 'No matching order found for that order number and security token.';
            }
        } elseif ($request->isPost() && $orderNum !== '' && $email !== '') {
            // Guest lookup requires BOTH exact order number AND matching billing email
            $order = Order::findByNumberAndEmail($orderNum, $email);
            if (!$order) {
                $lookupError = 'Order details did not match our records. Please double-check both Order Number and Email.';
            }
        } elseif ($orderNum !== '' && ($cid = Session::get('customer_id'))) {
            $found = \App\Core\Database::fetchOne('SELECT id FROM orders WHERE order_number = ? AND customer_id = ? LIMIT 1', [$orderNum, (int) $cid]);
            if ($found) {
                $order = Order::findDetailed((int) $found['id']);
            }
        }

        $html = View::render('storefront/order_tracking', [
            'pageTitle' => 'Track Order | Woodland Blade',
            'metaDescription' => 'Check real-time payment verification and shipment status for your Woodland Blade order.',
            'order' => $order,
            'lookupError' => $lookupError,
            'banks' => BankAccount::getActive(),
        ], 'layouts/storefront');

        Response::html($html);
    }
}

