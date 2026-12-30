<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Security;
use App\Helpers\Uploader;
use App\Models\Order;

class PaymentService
{
    public function submitPaymentProof(int $orderId, array $input, ?array $proofFile, string $ip): array
    {
        $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? LIMIT 1', [$orderId]);
        if (!$order) {
            throw new \InvalidArgumentException('Order not found.');
        }
        if (in_array($order['order_status'], ['cancelled', 'refunded'], true)) {
            throw new \InvalidArgumentException('Payment proof cannot be submitted for a cancelled or refunded order.');
        }

        $txRef = trim((string) ($input['transaction_reference'] ?? ''));
        $payDate = trim((string) ($input['payment_date'] ?? ''));
        $senderName = trim((string) ($input['sender_name'] ?? ''));
        $bankAccountId = !empty($input['bank_account_id']) ? (int) $input['bank_account_id'] : null;

        if ($txRef === '' || strlen($txRef) < 3) {
            throw new \InvalidArgumentException('Please enter a valid bank transaction reference number.');
        }
        if ($payDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $payDate)) {
            throw new \InvalidArgumentException('Invalid payment date format.');
        }

        $uploaded = null;
        if ($proofFile && ($proofFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded = Uploader::uploadProtectedDocument($proofFile, 'payment_proofs');
        }

        $now = gmdate('Y-m-d H:i:s');
        Database::transaction(function () use ($orderId, $order, $txRef, $payDate, $senderName, $bankAccountId, $input, $uploaded, $ip, $now) {
            $payment = Database::fetchOne('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$orderId]);
            if (!$payment) {
                $paymentId = (int) Database::insert(
                    'INSERT INTO payments (order_id, bank_account_id, payment_method, amount_payable, currency_code, verification_status, created_at, updated_at)
                     VALUES (?, ?, "bank_transfer", ?, ?, "awaiting_payment", ?, ?)',
                    [$orderId, $bankAccountId, $order['required_advance_amount'], $order['currency_code'], $now, $now]
                );
            } else {
                $paymentId = (int) $payment['id'];
            }

            // NEVER mark verified automatically; move strictly to proof_submitted / verification_pending
            Database::execute(
                'UPDATE payments SET bank_account_id = COALESCE(?, bank_account_id), transaction_reference = ?, payment_date = ?, sender_name = ?, notes = ?, verification_status = "verification_pending", updated_at = ? WHERE id = ?',
                [$bankAccountId, $txRef, $payDate ?: null, $senderName ?: null, trim((string) ($input['notes'] ?? '')), $now, $paymentId]
            );

            if ($uploaded) {
                Database::insert(
                    'INSERT INTO payment_proofs (payment_id, order_id, file_path, original_filename, mime_type, file_size, uploaded_by_ip, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$paymentId, $orderId, $uploaded['file_path'], $uploaded['original_filename'], $uploaded['mime_type'], $uploaded['file_size'], $ip, $now]
                );
            }

            $newOrderStatus = in_array($order['order_status'], ['new', 'awaiting_payment'], true) ? 'payment_under_review' : $order['order_status'];
            Database::execute(
                'UPDATE orders SET payment_status = "verification_pending", order_status = ?, updated_at = ? WHERE id = ?',
                [$newOrderStatus, $now, $orderId]
            );

            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, created_at)
                 VALUES (?, "payment", ?, "verification_pending", ?, ?)',
                [$orderId, $order['payment_status'], "Customer submitted bank transfer ref: {$txRef}", $now]
            );
        });

        $updated = Order::findDetailed($orderId);
        try {
            $adminEmail = (string) (\App\Core\App::settings()['contact_email'] ?? config('mail.admin_notify_email', 'admin@woodlandblade.com'));
            (new MailService())->sendTemplate(
                $adminEmail,
                'Woodland Blade Finance',
                "Payment Proof Submitted — Order {$updated['order_number']}",
                'payment_proof_submitted',
                ['order' => $updated],
                'order',
                $orderId
            );
        } catch (\Throwable) {
        }

        return $updated;
    }

    public function verifyPayment(int $paymentId, float $amountReceived, int $adminId, string $note = ''): array
    {
        if ($amountReceived <= 0) {
            throw new \InvalidArgumentException('Verified received amount must be greater than zero.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $orderId = 0;

        Database::transaction(function () use ($paymentId, $amountReceived, $adminId, $note, $now, &$orderId) {
            $payment = Database::fetchOne('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
            if (!$payment) {
                throw new \InvalidArgumentException('Payment record not found.');
            }
            $orderId = (int) $payment['order_id'];
            $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$order) {
                throw new \InvalidArgumentException('Order not found.');
            }
            if (in_array($order['order_status'], ['cancelled', 'refunded'], true)) {
                throw new \InvalidArgumentException('Cannot verify payment on a cancelled or refunded order.');
            }

            $grandTotal = (float) $order['grand_total'];
            $totalReceived = round($amountReceived, 2);
            $newBalance = max(0.0, round($grandTotal - $totalReceived, 2));

            $isFullyPaid = ($totalReceived + 0.01 >= $grandTotal);
            $payVerStatus = $isFullyPaid ? 'verified' : 'partially_paid';
            $orderPayStatus = $isFullyPaid ? 'fully_paid' : 'partially_paid';

            Database::execute(
                'UPDATE payments SET amount_received = ?, verification_status = ?, verified_by = ?, verified_at = ?, rejection_reason = NULL, updated_at = ? WHERE id = ?',
                [$totalReceived, $payVerStatus, $adminId, $now, $now, $paymentId]
            );

            $nextOrderStatus = in_array($order['order_status'], ['new', 'awaiting_payment', 'payment_under_review'], true)
                ? 'payment_confirmed'
                : $order['order_status'];

            Database::execute(
                'UPDATE orders SET amount_paid = ?, balance_due = ?, payment_status = ?, order_status = ?, paid_at = COALESCE(paid_at, ?), updated_at = ? WHERE id = ?',
                [$totalReceived, $newBalance, $orderPayStatus, $nextOrderStatus, $now, $now, $orderId]
            );

            // Commit stock reservation now that funds are genuinely verified
            (new InventoryService())->commitReservation($orderId, $adminId);

            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, changed_by_admin_id, created_at)
                 VALUES (?, "payment", ?, ?, ?, ?, ?)',
                [$orderId, $order['payment_status'], $orderPayStatus, $note ?: ('Verified receipt of ' . money($totalReceived, $order['currency_code'])), $adminId, $now]
            );

            Security::auditLog($adminId, 'payment.verified', 'order', $orderId, [
                'payment_status' => $order['payment_status'],
                'amount_paid' => $order['amount_paid'],
            ], [
                'payment_status' => $orderPayStatus,
                'amount_received' => $totalReceived,
                'payment_id' => $paymentId,
            ]);
        });

        $updatedOrder = Order::findDetailed($orderId);

        // Trigger low-stock check & customer payment confirmation email
        try {
            $mail = new MailService();
            foreach ($updatedOrder['items'] as $item) {
                if (!empty($item['product_id'])) {
                    $mail->notifyLowStockIfNeeded((int) $item['product_id']);
                }
            }
            $mail->sendTemplate(
                $updatedOrder['guest_email'],
                $updatedOrder['customer_name'],
                "Payment Verified — Order {$updatedOrder['order_number']}",
                'payment_verified',
                ['order' => $updatedOrder],
                'order',
                $orderId
            );
        } catch (\Throwable) {
        }

        return $updatedOrder;
    }

    public function rejectPayment(int $paymentId, int $adminId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Please specify a clear rejection reason for the customer.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $orderId = 0;

        Database::transaction(function () use ($paymentId, $adminId, $reason, $now, &$orderId) {
            $payment = Database::fetchOne('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
            if (!$payment) {
                throw new \InvalidArgumentException('Payment record not found.');
            }
            $orderId = (int) $payment['order_id'];
            $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);

            Database::execute(
                'UPDATE payments SET verification_status = "rejected", rejection_reason = ?, verified_by = ?, verified_at = ?, updated_at = ? WHERE id = ?',
                [$reason, $adminId, $now, $now, $paymentId]
            );

            Database::execute(
                'UPDATE orders SET payment_status = "payment_rejected", order_status = "awaiting_payment", updated_at = ? WHERE id = ?',
                [$now, $orderId]
            );

            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, changed_by_admin_id, created_at)
                 VALUES (?, "payment", ?, "payment_rejected", ?, ?, ?)',
                [$orderId, $order['payment_status'], $reason, $adminId, $now]
            );

            Security::auditLog($adminId, 'payment.rejected', 'order', $orderId, ['payment_status' => $order['payment_status']], ['reason' => $reason]);
        });

        return Order::findDetailed($orderId);
    }

    public function processRefund(int $orderId, float $amount, string $reason, bool $restockItems, int $adminId, string $referenceCode = ''): array
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Refund amount must be positive.');
        }

        $now = gmdate('Y-m-d H:i:s');
        Database::transaction(function () use ($orderId, $amount, $reason, $restockItems, $adminId, $referenceCode, $now) {
            $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$order) {
                throw new \InvalidArgumentException('Order not found.');
            }
            $alreadyRefunded = (float) Database::fetchColumn('SELECT COALESCE(SUM(refund_amount), 0) FROM refunds WHERE order_id = ?', [$orderId]);
            $maxRefundable = max(0.0, (float) $order['amount_paid'] - $alreadyRefunded);
            if ($amount > $maxRefundable + 0.01) {
                throw new \InvalidArgumentException('Refund amount (' . money($amount) . ') cannot exceed verified collected funds (' . money($maxRefundable) . ').');
            }

            $paymentId = Database::fetchColumn('SELECT id FROM payments WHERE order_id = ? AND verification_status IN ("verified","partially_paid") ORDER BY id DESC LIMIT 1', [$orderId]);

            Database::insert(
                'INSERT INTO refunds (order_id, payment_id, refund_amount, reason, refund_method, reference_code, restock_items, processed_by, refunded_at, created_at)
                 VALUES (?, ?, ?, ?, "Bank Transfer Reversal", ?, ?, ?, ?, ?)',
                [$orderId, $paymentId ?: null, $amount, $reason, $referenceCode ?: null, $restockItems ? 1 : 0, $adminId, $now, $now]
            );

            if ($restockItems) {
                (new InventoryService())->restockReturn($orderId, $adminId, 'Refund restock: ' . $reason);
            }

            $newRefundTotal = $alreadyRefunded + $amount;
            $isFullRefund = ($newRefundTotal + 0.01 >= (float) $order['amount_paid']);

            if ($isFullRefund) {
                Database::execute(
                    'UPDATE orders SET payment_status = "refunded", order_status = "refunded", updated_at = ? WHERE id = ?',
                    [$now, $orderId]
                );
                if ($paymentId) {
                    Database::execute('UPDATE payments SET verification_status = "refunded", updated_at = ? WHERE id = ?', [$now, $paymentId]);
                }
            }

            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, changed_by_admin_id, created_at)
                 VALUES (?, "order", ?, ?, ?, ?, ?)',
                [$orderId, $order['order_status'], $isFullRefund ? 'refunded' : $order['order_status'], 'Refund recorded: ' . money($amount) . ' — ' . $reason, $adminId, $now]
            );

            Security::auditLog($adminId, 'order.refunded', 'order', $orderId, null, ['refund_amount' => $amount, 'restock' => $restockItems]);
        });

        return Order::findDetailed($orderId);
    }
}

