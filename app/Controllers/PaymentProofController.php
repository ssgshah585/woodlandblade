<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Order;
use App\Services\PaymentService;

class PaymentProofController
{
    public function submit(Request $request): void
    {
        $orderNumber = trim((string) $request->input('order_number', ''));
        $token = trim((string) $request->input('tracking_token', ''));

        $order = null;
        if ($token !== '') {
            $order = Order::findByNumberAndToken($orderNumber, $token);
        } elseif ($cid = Session::get('customer_id')) {
            $order = \App\Core\Database::fetchOne('SELECT * FROM orders WHERE order_number = ? AND customer_id = ?', [$orderNumber, (int) $cid]);
        }

        if (!$order) {
            Session::flash('error', 'Unable to verify order ownership for payment proof submission.');
            Response::redirect('/track-order');
            return;
        }

        try {
            (new PaymentService())->submitPaymentProof(
                (int) $order['id'],
                $request->all(),
                $request->file('payment_proof'),
                $request->ip()
            );
            Session::flash('success', 'Thank you! Your bank transfer reference and proof have been submitted for independent verification by our finance desk.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        $redirToken = $order['tracking_token'];
        Response::redirect('/order-confirmation/' . urlencode($order['order_number']) . '?token=' . urlencode($redirToken));
    }
}

