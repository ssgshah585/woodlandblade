<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Helpers\Security;
use App\Helpers\Uploader;
use App\Models\CustomOrder;
use App\Models\Order;
use App\Models\ShippingZone;

class CustomOrderService
{
    public function createRequest(array $input, ?array $primaryFile, array $extraFiles = [], ?int $customerId = null): array
    {
        if (!$primaryFile || ($primaryFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new \InvalidArgumentException('Please attach a clear reference picture of the blade or product you want custom-made.');
        }

        $primaryUpload = Uploader::uploadPublicImage($primaryFile, 'custom_orders', true);
        $extraPaths = [];
        foreach (array_slice($extraFiles, 0, 3) as $ef) {
            if (($ef['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $extraPaths[] = Uploader::uploadPublicImage($ef, 'custom_orders', true)['file_path'];
            }
        }

        $countries = ShippingZone::getAvailableCountries();
        $countryCode = strtoupper(trim((string) ($input['shipping_country'] ?? 'US')));
        $countryName = $countries[$countryCode] ?? $countryCode;
        $qty = max(1, min(100, (int) ($input['quantity'] ?? 1)));

        $reqNumber = CustomOrder::generateRequestNumber();
        $token = Security::randomToken(24); // 48 hex chars
        $now = gmdate('Y-m-d H:i:s');

        $id = (int) Database::insert(
            'INSERT INTO custom_order_requests (
                request_number, access_token, customer_id, customer_name, email, phone,
                shipping_country, shipping_country_name, shipping_state, shipping_city, shipping_postal_code, shipping_address,
                blade_category, title, desired_steel, desired_handle, blade_length, overall_length,
                quantity, customer_budget_note, design_notes, reference_image_path, extra_images_json,
                status, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_review", ?, ?)',
            [
                $reqNumber,
                $token,
                $customerId,
                trim((string) $input['full_name']),
                trim((string) $input['email']),
                trim((string) $input['phone']),
                $countryCode,
                $countryName,
                trim((string) ($input['shipping_state'] ?? '')),
                trim((string) $input['shipping_city']),
                trim((string) ($input['shipping_postal_code'] ?? '')),
                trim((string) $input['shipping_address']),
                trim((string) $input['blade_category']),
                trim((string) $input['title']),
                trim((string) ($input['desired_steel'] ?? '')),
                trim((string) ($input['desired_handle'] ?? '')),
                trim((string) ($input['blade_length'] ?? '')),
                trim((string) ($input['overall_length'] ?? '')),
                $qty,
                trim((string) ($input['customer_budget_note'] ?? '')),
                trim((string) $input['design_notes']),
                $primaryUpload['file_path'],
                json_encode($extraPaths, JSON_UNESCAPED_SLASHES),
                $now,
                $now,
            ]
        );

        $created = CustomOrder::findDetailed($id);

        try {
            $adminEmail = (string) (App::settings()['contact_email'] ?? config('mail.admin_notify_email', 'admin@woodlandblade.com'));
            (new MailService())->sendTemplate(
                $adminEmail,
                'Woodland Blade Forge Desk',
                "New Custom Blade Request {$reqNumber} — {$created['title']}",
                'custom_order_submitted',
                ['req' => $created],
                'custom_order',
                $id
            );
        } catch (\Throwable) {
        }

        return $created;
    }

    public function sendQuotation(int $requestId, array $input, int $adminId): array
    {
        $req = Database::fetchOne('SELECT * FROM custom_order_requests WHERE id = ? LIMIT 1', [$requestId]);
        if (!$req) {
            throw new \InvalidArgumentException('Custom commission request not found.');
        }
        if ($req['status'] === 'accepted' && !empty($req['order_id'])) {
            throw new \InvalidArgumentException('Quotation has already been accepted and converted into an order.');
        }

        $qty = max(1, (int) $req['quantity']);
        $unitPrice = round((float) ($input['quoted_unit_price'] ?? 0), 2);
        $costEst = max(0.0, round((float) ($input['quoted_cost_estimate'] ?? 0), 2));
        $shipping = max(0.0, round((float) ($input['quoted_shipping_amount'] ?? 0), 2));
        $tax = max(0.0, round((float) ($input['quoted_tax_amount'] ?? 0), 2));

        if ($unitPrice <= 0) {
            throw new \InvalidArgumentException('Quoted unit price must be greater than zero.');
        }

        $total = round(($unitPrice * $qty) + $shipping + $tax, 2);
        $payMode = ($input['quoted_payment_mode'] ?? 'full_advance') === 'partial_deposit' ? 'partial_deposit' : 'full_advance';
        $advanceAmount = $total;
        if ($payMode === 'partial_deposit') {
            $reqAdv = round((float) ($input['quoted_advance_amount'] ?? 0), 2);
            if ($reqAdv <= 0 || $reqAdv > $total) {
                throw new \InvalidArgumentException('Advance deposit amount must be greater than 0 and cannot exceed total quotation value.');
            }
            $advanceAmount = $reqAdv;
        }

        $currency = strtoupper(trim((string) ($input['quoted_currency_code'] ?? 'USD')));
        $validCurrency = Database::fetchColumn('SELECT currency_code FROM currency_rates WHERE currency_code = ? AND is_active = 1 LIMIT 1', [$currency]);
        if (!$validCurrency) {
            $currency = 'USD';
        }

        $validUntil = trim((string) ($input['quote_valid_until'] ?? ''));
        if ($validUntil !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $validUntil)) {
            throw new \InvalidArgumentException('Invalid quote expiration date format.');
        }

        $leadTime = trim((string) ($input['quoted_lead_time'] ?? '3–4 weeks custom forging & hand finishing'));
        $adminNotes = trim((string) ($input['admin_quote_notes'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');

        Database::execute(
            'UPDATE custom_order_requests
             SET status = "quoted",
                 quoted_unit_price = ?,
                 quoted_cost_estimate = ?,
                 quoted_shipping_amount = ?,
                 quoted_tax_amount = ?,
                 quoted_total = ?,
                 quoted_currency_code = ?,
                 quoted_lead_time = ?,
                 quoted_payment_mode = ?,
                 quoted_advance_amount = ?,
                 quote_valid_until = ?,
                 admin_quote_notes = ?,
                 quoted_by_admin_id = ?,
                 quoted_at = ?,
                 declined_at = NULL,
                 updated_at = ?
             WHERE id = ?',
            [
                $unitPrice,
                $costEst,
                $shipping,
                $tax,
                $total,
                $currency,
                $leadTime,
                $payMode,
                $advanceAmount,
                $validUntil !== '' ? $validUntil : null,
                $adminNotes,
                $adminId,
                $now,
                $now,
                $requestId,
            ]
        );

        Security::auditLog($adminId, 'custom_order.quoted', 'custom_order', $requestId, ['status' => $req['status']], [
            'quoted_total' => $total,
            'currency' => $currency,
            'payment_mode' => $payMode,
            'advance_amount' => $advanceAmount,
        ]);

        $updated = CustomOrder::findDetailed($requestId);

        try {
            (new MailService())->sendTemplate(
                $updated['email'],
                $updated['customer_name'],
                "Custom Blade Quotation Ready — {$updated['request_number']}",
                'custom_order_quote',
                ['req' => $updated],
                'custom_order',
                $requestId
            );
        } catch (\Throwable) {
        }

        return $updated;
    }

    public function acceptAndPlaceOrder(string $token, array $input, ?int $sessionCustomerId = null): array
    {
        $paymentMethod = (string) ($input['payment_method'] ?? 'bank_transfer');
        if (!in_array($paymentMethod, ['bank_transfer', 'direct_deposit'], true)) {
            throw new \InvalidArgumentException('Cash on Delivery is not offered. Please select an advance bank transfer method.');
        }

        $bankAccountId = (int) ($input['bank_account_id'] ?? 0);
        $bank = Database::fetchOne('SELECT * FROM bank_accounts WHERE id = ? AND is_active = 1 LIMIT 1', [$bankAccountId]);
        if (!$bank) {
            throw new \InvalidArgumentException('Please select a valid active bank account for advance payment.');
        }

        if (empty($input['age_confirmed'])) {
            throw new \InvalidArgumentException('You must confirm you are 18+ years old and comply with applicable blade ownership laws.');
        }

        $decisionNotes = trim((string) ($input['customer_decision_notes'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');

        $orderId = Database::transaction(function () use ($token, $input, $paymentMethod, $bankAccountId, $decisionNotes, $sessionCustomerId, $now) {
            $req = Database::fetchOne('SELECT * FROM custom_order_requests WHERE access_token = ? FOR UPDATE', [trim($token)]);
            if (!$req) {
                throw new \InvalidArgumentException('Custom commission request not found.');
            }
            if ($req['status'] === 'accepted' && !empty($req['order_id'])) {
                return (int) $req['order_id'];
            }
            if ($req['status'] !== 'quoted') {
                throw new \InvalidArgumentException('This request is not currently awaiting quotation acceptance.');
            }
            if (!empty($req['quote_valid_until']) && $req['quote_valid_until'] < gmdate('Y-m-d')) {
                throw new \InvalidArgumentException('This quotation has expired. Please contact us or request a fresh quote.');
            }

            $qty = max(1, (int) $req['quantity']);
            $unitPrice = (float) $req['quoted_unit_price'];
            $unitCost = (float) $req['quoted_cost_estimate'];
            $subtotal = round($unitPrice * $qty, 2);
            $shipping = (float) $req['quoted_shipping_amount'];
            $tax = (float) $req['quoted_tax_amount'];
            $grandTotal = (float) $req['quoted_total'];
            $requiredAdvance = (float) ($req['quoted_advance_amount'] ?: $grandTotal);
            $currency = (string) ($req['quoted_currency_code'] ?: 'USD');
            $rateToUsd = (float) (Database::fetchColumn('SELECT exchange_rate_to_usd FROM currency_rates WHERE currency_code = ? LIMIT 1', [$currency]) ?: 1.0);

            $orderNumber = Order::generateOrderNumber();
            $trackingToken = Security::randomToken(24);
            $customerId = $sessionCustomerId ?: ($req['customer_id'] ? (int) $req['customer_id'] : null);

            // Allow confirming or keeping submitted shipping address
            $countries = ShippingZone::getAvailableCountries();
            $shipCountry = strtoupper(trim((string) ($input['shipping_country'] ?? $req['shipping_country'])));
            $shipCountryName = $countries[$shipCountry] ?? $req['shipping_country_name'];
            $shipCity = trim((string) ($input['shipping_city'] ?? '')) ?: $req['shipping_city'];
            $shipState = trim((string) ($input['shipping_state'] ?? ($req['shipping_state'] ?? '')));
            $shipPostal = trim((string) ($input['shipping_postal_code'] ?? ($req['shipping_postal_code'] ?? '')));
            $shipAddr = trim((string) ($input['shipping_address'] ?? '')) ?: $req['shipping_address'];
            $phone = trim((string) ($input['phone'] ?? '')) ?: $req['phone'];

            $orderNotes = trim(
                "Custom Commission {$req['request_number']} ({$req['quoted_lead_time']})"
                . ($decisionNotes !== '' ? " — Customer Note: {$decisionNotes}" : '')
            );

            $orderId = (int) Database::insert(
                'INSERT INTO orders (
                    order_number, tracking_token, customer_id, guest_email, customer_name, customer_phone,
                    shipping_country, shipping_country_name, shipping_state, shipping_city, shipping_postal_code, shipping_address,
                    order_notes, age_confirmed, currency_code, exchange_rate_to_base,
                    subtotal, discount_amount, shipping_amount, shipping_cost_actual, tax_amount, grand_total,
                    payment_mode, required_advance_amount, amount_paid, balance_due,
                    payment_status, order_status, stock_reserved, placed_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 0.00, ?, 0.00, ?, ?, ?, ?, 0.00, ?, "awaiting_payment", "awaiting_payment", 0, ?, ?, ?)',
                [
                    $orderNumber,
                    $trackingToken,
                    $customerId,
                    $req['email'],
                    $req['customer_name'],
                    $phone,
                    $shipCountry,
                    $shipCountryName,
                    $shipState,
                    $shipCity,
                    $shipPostal,
                    $shipAddr,
                    $orderNotes,
                    $currency,
                    $rateToUsd,
                    $subtotal,
                    $shipping,
                    $tax,
                    $grandTotal,
                    $req['quoted_payment_mode'] ?: 'full_advance',
                    $requiredAdvance,
                    $grandTotal,
                    $now,
                    $now,
                    $now,
                ]
            );

            $variantMeta = trim(implode(' · ', array_filter([$req['blade_category'], $req['desired_steel'], $req['desired_handle']])));
            Database::insert(
                'INSERT INTO order_items (
                    order_id, product_id, variant_id, product_name_snapshot, variant_name_snapshot, sku_snapshot,
                    quantity, unit_price_snapshot, unit_cost_snapshot, line_total, line_cost_total, weight_grams_snapshot
                ) VALUES (?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, 550)',
                [
                    $orderId,
                    'Custom Commission: ' . $req['title'],
                    $variantMeta !== '' ? $variantMeta : 'Bespoke Custom Order',
                    $req['request_number'],
                    $qty,
                    $unitPrice,
                    $unitCost,
                    $subtotal,
                    round($unitCost * $qty, 2),
                ]
            );

            Database::insert(
                'INSERT INTO payments (
                    order_id, bank_account_id, payment_method, amount_payable, amount_received,
                    currency_code, verification_status, created_at, updated_at
                ) VALUES (?, ?, ?, ?, 0.00, ?, "awaiting_payment", ?, ?)',
                [$orderId, $bankAccountId, $paymentMethod, $requiredAdvance, $currency, $now, $now]
            );

            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, created_at)
                 VALUES (?, "order", "new", "awaiting_payment", ?, ?)',
                [$orderId, "Custom commission quotation {$req['request_number']} accepted by customer. Advance bank transfer requested.", $now]
            );

            (new AttributionService())->attachToOrder($orderId);

            Database::execute(
                'UPDATE custom_order_requests
                 SET status = "accepted",
                     customer_id = COALESCE(customer_id, ?),
                     customer_decision_notes = ?,
                     accepted_at = ?,
                     order_id = ?,
                     updated_at = ?
                 WHERE id = ?',
                [$customerId, $decisionNotes !== '' ? $decisionNotes : null, $now, $orderId, $now, (int) $req['id']]
            );

            return $orderId;
        });

        $order = Order::findDetailed($orderId);

        try {
            (new MailService())->sendTemplate(
                $order['guest_email'],
                $order['customer_name'],
                "Custom Order {$order['order_number']} Placed — Advance Payment Instructions",
                'order_confirmation',
                ['order' => $order, 'bank' => $bank],
                'order',
                $orderId
            );
        } catch (\Throwable) {
        }

        return $order;
    }

    public function declineQuote(string $token, string $reason = ''): void
    {
        $req = Database::fetchOne('SELECT id, status FROM custom_order_requests WHERE access_token = ? LIMIT 1', [trim($token)]);
        if (!$req) {
            throw new \InvalidArgumentException('Custom commission request not found.');
        }
        if ($req['status'] !== 'quoted') {
            throw new \InvalidArgumentException('Only quoted requests can be declined.');
        }
        $now = gmdate('Y-m-d H:i:s');
        Database::execute(
            'UPDATE custom_order_requests SET status = "declined", customer_decision_notes = ?, declined_at = ?, updated_at = ? WHERE id = ?',
            [trim($reason) !== '' ? trim($reason) : null, $now, $now, (int) $req['id']]
        );
    }
}

