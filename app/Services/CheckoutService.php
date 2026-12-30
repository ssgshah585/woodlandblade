<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Helpers\Security;
use App\Models\BankAccount;
use App\Models\Coupon;
use App\Models\Order;

class CheckoutService
{
    public function placeOrder(array $input): array
    {
        $cartService = new CartService();
        $shippingCountry = strtoupper(trim((string) ($input['shipping_country'] ?? '')));
        $summary = $cartService->getCartSummary($shippingCountry);

        if (empty($summary['items'])) {
            throw new \InvalidArgumentException('Your shopping cart is empty.');
        }

        if (!$summary['shipping']['allowed']) {
            throw new \InvalidArgumentException($summary['shipping']['reason'] ?? 'Shipping is unavailable to the selected destination.');
        }

        $paymentMethod = (string) ($input['payment_method'] ?? 'bank_transfer');
        if (!in_array($paymentMethod, ['bank_transfer', 'direct_deposit'], true)) {
            throw new \InvalidArgumentException('Cash on Delivery is not offered. Please select an advance bank transfer method.');
        }

        $bankAccountId = (int) ($input['bank_account_id'] ?? 0);
        $bank = Database::fetchOne('SELECT * FROM bank_accounts WHERE id = ? AND is_active = 1 LIMIT 1', [$bankAccountId]);
        if (!$bank) {
            throw new \InvalidArgumentException('Please select a valid active bank account for advance payment.');
        }

        $requiresAge = false;
        foreach ($summary['items'] as $item) {
            if ((int) ($item['age_restricted'] ?? 1) === 1) {
                $requiresAge = true;
                break;
            }
        }
        if ($requiresAge && empty($input['age_confirmed'])) {
            throw new \InvalidArgumentException('You must confirm you are at least 18 years of age and comply with local blade ownership laws.');
        }

        $customerId = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
        $orderNumber = Order::generateOrderNumber();
        $trackingToken = Security::randomToken(24); // 48 hex chars
        $now = gmdate('Y-m-d H:i:s');
        $reserveHours = (int) config('app.stock_reservation_hours', 48);
        $reservedUntil = gmdate('Y-m-d H:i:s', time() + ($reserveHours * 3600));

        // Resolve coupon ID if applied
        $couponId = null;
        $couponCode = $summary['coupon_code'] ?? null;
        if ($couponCode) {
            $coupon = Coupon::findByCode($couponCode);
            if ($coupon) {
                $couponId = (int) $coupon['id'];
            }
        }

        $currency = active_currency();
        $rateToUsd = (float) (Database::fetchColumn('SELECT exchange_rate_to_usd FROM currency_rates WHERE currency_code = ? LIMIT 1', [$currency]) ?: 1.0);
        $grandTotal = (float) $summary['grand_total'];
        $requiredAdvance = (float) $summary['advance']['required_amount'];
        $paymentMode = $summary['advance']['mode'];

        $orderId = Database::transaction(function () use (
            $input, $summary, $orderNumber, $trackingToken, $customerId, $shippingCountry,
            $currency, $rateToUsd, $grandTotal, $paymentMode, $requiredAdvance,
            $couponId, $couponCode, $reservedUntil, $now, $paymentMethod, $bankAccountId
        ) {
            // Consume only the reviewed lines, in the same transaction as the order.
            // A duplicate submission cannot purchase an already consumed snapshot.
            foreach ($summary['items'] as $line) {
                $removed = Database::execute(
                    'DELETE FROM cart_items WHERE id = ? AND cart_id = ? AND quantity = ?',
                    [$line['cart_item_id'], $summary['cart_id'], $line['quantity']]
                );
                if ($removed !== 1) {
                    throw new \InvalidArgumentException('Your bag has changed. Review it and check for an existing order before trying again.');
                }
            }
            Database::execute('UPDATE carts SET coupon_code = NULL, updated_at = ? WHERE id = ?', [$now, $summary['cart_id']]);

            $orderId = (int) Database::insert(
                'INSERT INTO orders (
                    order_number, tracking_token, customer_id, guest_email, customer_name, customer_phone,
                    shipping_country, shipping_country_name, shipping_state, shipping_city, shipping_postal_code, shipping_address,
                    order_notes, age_confirmed, currency_code, exchange_rate_to_base,
                    subtotal, discount_amount, shipping_amount, shipping_cost_actual, tax_amount, grand_total,
                    payment_mode, required_advance_amount, amount_paid, balance_due,
                    payment_status, order_status, coupon_id, coupon_code,
                    stock_reserved, stock_reserved_until, placed_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $orderNumber,
                    $trackingToken,
                    $customerId,
                    trim((string) $input['email']),
                    trim((string) $input['full_name']),
                    trim((string) $input['phone']),
                    $shippingCountry,
                    $summary['shipping']['country_name'],
                    trim((string) ($input['shipping_state'] ?? '')),
                    trim((string) $input['shipping_city']),
                    trim((string) ($input['shipping_postal_code'] ?? '')),
                    trim((string) $input['shipping_address']),
                    trim((string) ($input['order_notes'] ?? '')),
                    !empty($input['age_confirmed']) ? 1 : 0,
                    $currency,
                    $rateToUsd,
                    $summary['subtotal'],
                    $summary['discount_amount'],
                    $summary['shipping_amount'],
                    0.00,
                    $summary['tax_amount'],
                    $grandTotal,
                    $paymentMode,
                    $requiredAdvance,
                    0.00,
                    $grandTotal,
                    'awaiting_payment',
                    'awaiting_payment',
                    $couponId,
                    $couponCode,
                    1,
                    $reservedUntil,
                    $now,
                    $now,
                    $now,
                ]
            );

            // Insert order item snapshots (preserving cost & price at purchase time)
            foreach ($summary['items'] as $item) {
                $qty = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $unitCost = (float) $item['unit_cost'];
                $isPersonalized = (int) ($item['is_personalized'] ?? 0);
                Database::insert(
                    'INSERT INTO order_items (
                        order_id, product_id, variant_id, product_name_snapshot, variant_name_snapshot, sku_snapshot,
                        quantity, unit_price_snapshot, unit_cost_snapshot, line_total, line_cost_total, weight_grams_snapshot,
                        is_personalized, personalization_type, personalization_text, personalization_logo,
                        personalization_font, personalization_position, personalization_fee
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $orderId,
                        (int) $item['product_id'],
                        !empty($item['variant_id']) ? (int) $item['variant_id'] : null,
                        (string) $item['name'],
                        $item['variant_name'] ?? null,
                        (string) ($item['variant_sku'] ?: $item['sku']),
                        $qty,
                        $unitPrice,
                        $unitCost,
                        round($unitPrice * $qty, 2),
                        round($unitCost * $qty, 2),
                        (int) ($item['weight_grams'] ?? 400),
                        $isPersonalized,
                        $isPersonalized ? ($item['personalization_type'] ?? 'text') : 'none',
                        $item['personalization_text'] ?? null,
                        $item['personalization_logo'] ?? null,
                        $item['personalization_font'] ?? null,
                        $item['personalization_position'] ?? null,
                        (float) ($item['personalization_fee'] ?? 0.0),
                    ]
                );
            }

            // Reserve stock safely inside transaction
            (new InventoryService())->reserveForOrder($orderId, $summary['items']);

            // Record initial payment intent (strictly awaiting_payment)
            Database::insert(
                'INSERT INTO payments (
                    order_id, bank_account_id, payment_method, amount_payable, amount_received,
                    currency_code, verification_status, created_at, updated_at
                ) VALUES (?, ?, ?, ?, 0.00, ?, "awaiting_payment", ?, ?)',
                [$orderId, $bankAccountId, $paymentMethod, $requiredAdvance, $currency, $now, $now]
            );

            // Coupon redemption tracking
            if ($couponId && $summary['discount_amount'] > 0) {
                Database::execute('UPDATE coupons SET usage_count = usage_count + 1 WHERE id = ?', [$couponId]);
                Database::insert(
                    'INSERT INTO coupon_redemptions (coupon_id, order_id, customer_id, discount_applied, redeemed_at) VALUES (?, ?, ?, ?, ?)',
                    [$couponId, $orderId, $customerId, $summary['discount_amount'], $now]
                );
            }

            // Status history
            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, created_at)
                 VALUES (?, "order", "new", "awaiting_payment", "Order placed. Advance bank transfer payment requested.", ?)',
                [$orderId, $now]
            );

            // Campaign link attribution (last eligible click within attribution window)
            (new AttributionService())->attachToOrder($orderId);

            if ($customerId && !empty($input['save_address'])) {
                Database::insert(
                    'INSERT INTO customer_addresses (customer_id, label, full_name, phone, country_code, country_name, state_province, city, postal_code, address_line1, is_default)
                     VALUES (?, "Checkout Address", ?, ?, ?, ?, ?, ?, ?, ?, 0)',
                    [
                        $customerId,
                        trim((string) $input['full_name']),
                        trim((string) $input['phone']),
                        $shippingCountry,
                        $summary['shipping']['country_name'],
                        trim((string) ($input['shipping_state'] ?? '')),
                        trim((string) $input['shipping_city']),
                        trim((string) ($input['shipping_postal_code'] ?? '')),
                        trim((string) $input['shipping_address']),
                    ]
                );
            }
            return $orderId;
        });

        $order = Order::findDetailed($orderId);

        // Send Order Confirmation + Bank Instructions email
        try {
            (new MailService())->sendTemplate(
                $order['guest_email'],
                $order['customer_name'],
                "Order {$order['order_number']} Placed — Advance Payment Instructions",
                'order_confirmation',
                ['order' => $order, 'bank' => $bank],
                'order',
                $orderId
            );
        } catch (\Throwable) {
        }

        return $order;
    }
}

