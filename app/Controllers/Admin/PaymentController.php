<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\PaymentService;

class PaymentController
{
    public function index(Request $request): void
    {
        $payments = Database::fetchAll(
            'SELECT p.*, o.order_number, o.customer_name, o.grand_total, o.currency_code AS order_currency,
                    b.bank_name, a.full_name AS verified_by_name,
                    (SELECT COUNT(*) FROM payment_proofs pp WHERE pp.payment_id = p.id) AS proof_count
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             LEFT JOIN bank_accounts b ON b.id = p.bank_account_id
             LEFT JOIN admins a ON a.id = p.verified_by
             ORDER BY p.updated_at DESC, p.id DESC LIMIT 200'
        );
        Response::html(View::render('admin/payments/index', [
            'pageTitle' => 'Advance Payments Ledger | Woodland Blade Admin',
            'activeNav' => 'payments',
            'payments' => $payments,
        ], 'layouts/admin'));
    }

    public function verificationQueue(Request $request): void
    {
        $queue = Database::fetchAll(
            "SELECT p.*, o.order_number, o.customer_name, o.guest_email, o.grand_total, o.required_advance_amount, o.placed_at,
                    b.bank_name, b.account_number
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             LEFT JOIN bank_accounts b ON b.id = p.bank_account_id
             WHERE p.verification_status IN ('proof_submitted','verification_pending','awaiting_payment')
               AND o.order_status != 'cancelled'
             ORDER BY FIELD(p.verification_status, 'verification_pending','proof_submitted','awaiting_payment'), p.updated_at DESC"
        );
        foreach ($queue as &$item) {
            $item['proofs'] = Database::fetchAll('SELECT * FROM payment_proofs WHERE payment_id = ?', [$item['id']]);
        }

        Response::html(View::render('admin/payments/verification', [
            'pageTitle' => 'Payment Proof Verification | Woodland Blade Admin',
            'activeNav' => 'payment_verification',
            'queue' => $queue,
        ], 'layouts/admin'));
    }

    public function verify(Request $request, array $params): void
    {
        $paymentId = (int) ($params['id'] ?? 0);
        $amount = (float) $request->input('amount_received', 0);
        $note = trim((string) $request->input('note', ''));
        $adminId = (int) Session::get('admin_id');

        try {
            $order = (new PaymentService())->verifyPayment($paymentId, $amount, $adminId, $note);
            Session::flash('success', "Payment independently verified for order {$order['order_number']}.");
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect($request->referer() ?: '/admin/payments/verification');
    }

    public function reject(Request $request, array $params): void
    {
        $paymentId = (int) ($params['id'] ?? 0);
        $reason = trim((string) $request->input('reason', ''));
        $adminId = (int) Session::get('admin_id');

        try {
            $order = (new PaymentService())->rejectPayment($paymentId, $adminId, $reason);
            Session::flash('info', "Payment proof rejected for order {$order['order_number']}.");
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect($request->referer() ?: '/admin/payments/verification');
    }

    public function viewProtectedProof(Request $request, array $params): void
    {
        $proofId = (int) ($params['id'] ?? 0);
        $proof = Database::fetchOne('SELECT * FROM payment_proofs WHERE id = ? LIMIT 1', [$proofId]);
        if (!$proof) {
            Response::notFound();
            return;
        }
        $absPath = storage_path($proof['file_path']);
        Response::streamProtectedFile($absPath, $proof['mime_type'], $proof['original_filename'], true);
    }

    public function refunds(Request $request): void
    {
        $refunds = Database::fetchAll(
            'SELECT r.*, o.order_number, o.customer_name, o.currency_code, a.full_name AS admin_name
             FROM refunds r
             JOIN orders o ON o.id = r.order_id
             LEFT JOIN admins a ON a.id = r.processed_by
             ORDER BY r.refunded_at DESC'
        );
        $eligibleOrders = Database::fetchAll(
            "SELECT id, order_number, customer_name, amount_paid, currency_code FROM orders
             WHERE amount_paid > 0 AND order_status != 'refunded' ORDER BY id DESC LIMIT 100"
        );
        Response::html(View::render('admin/refunds/index', [
            'pageTitle' => 'Refunds & Cancellations | Woodland Blade Admin',
            'activeNav' => 'refunds',
            'refunds' => $refunds,
            'eligibleOrders' => $eligibleOrders,
        ], 'layouts/admin'));
    }

    public function processRefund(Request $request): void
    {
        $orderId = (int) $request->input('order_id', 0);
        $amount = (float) $request->input('refund_amount', 0);
        $reason = trim((string) $request->input('reason', 'Customer refund'));
        $ref = trim((string) $request->input('reference_code', ''));
        $restock = !empty($request->input('restock_items'));

        try {
            (new PaymentService())->processRefund($orderId, $amount, $reason, $restock, (int) Session::get('admin_id'), $ref);
            Session::flash('success', 'Refund recorded and financial P&L updated.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect($request->referer() ?: '/admin/refunds');
    }
}

