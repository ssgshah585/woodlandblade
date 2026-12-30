<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Core\Session;

class CartService
{
    public function getOrCreateCart(): array
    {
        $sessionId = Session::id();
        $customerId = Session::get('customer_id') ? (int) Session::get('customer_id') : null;

        if ($customerId) {
            $cart = Database::fetchOne('SELECT * FROM carts WHERE customer_id = ? ORDER BY id DESC LIMIT 1', [$customerId]);
            if ($cart) {
                return $cart;
            }
        }

        $cart = Database::fetchOne('SELECT * FROM carts WHERE session_id = ? ORDER BY id DESC LIMIT 1', [$sessionId]);
        if ($cart) {
            if ($customerId && empty($cart['customer_id'])) {
                Database::execute('UPDATE carts SET customer_id = ? WHERE id = ?', [$customerId, $cart['id']]);
                $cart['customer_id'] = $customerId;
            }
            return $cart;
        }

        $now = gmdate('Y-m-d H:i:s');
        $expires = gmdate('Y-m-d H:i:s', time() + 30 * 86400);
        $id = (int) Database::insert(
            'INSERT INTO carts (session_id, customer_id, currency_code, expires_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$sessionId, $customerId, active_currency(), $expires, $now, $now]
        );
        return Database::fetchOne('SELECT * FROM carts WHERE id = ?', [$id]);
    }

    public function mergeGuestCartOnLogin(int $customerId): void
    {
        $sessionId = Session::id();
        $guestCart = Database::fetchOne('SELECT * FROM carts WHERE session_id = ? AND customer_id IS NULL LIMIT 1', [$sessionId]);
        if (!$guestCart) {
            return;
        }
        $custCart = Database::fetchOne('SELECT * FROM carts WHERE customer_id = ? LIMIT 1', [$customerId]);
        if (!$custCart) {
            Database::execute('UPDATE carts SET customer_id = ? WHERE id = ?', [$customerId, $guestCart['id']]);
            return;
        }

        $guestItems = Database::fetchAll('SELECT * FROM cart_items WHERE cart_id = ?', [$guestCart['id']]);
        foreach ($guestItems as $gi) {
            $existing = Database::fetchOne(
                'SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND (variant_id <=> ?) AND is_personalized = ? AND (personalization_text <=> ?) AND (personalization_logo <=> ?) AND (personalization_font <=> ?) AND (personalization_position <=> ?)',
                [
                    $custCart['id'],
                    $gi['product_id'],
                    $gi['variant_id'],
                    (int) ($gi['is_personalized'] ?? 0),
                    $gi['personalization_text'] ?? null,
                    $gi['personalization_logo'] ?? null,
                    $gi['personalization_font'] ?? null,
                    $gi['personalization_position'] ?? null,
                ]
            );
            if ($existing) {
                Database::execute('UPDATE cart_items SET quantity = quantity + ? WHERE id = ?', [$gi['quantity'], $existing['id']]);
            } else {
                Database::execute('UPDATE cart_items SET cart_id = ? WHERE id = ?', [$custCart['id'], $gi['id']]);
            }
        }
        Database::execute('DELETE FROM carts WHERE id = ?', [$guestCart['id']]);
    }

    // Multiple engraving choices can draw from the same product and variant inventory.
    private function remainingStock(int $cartId, int $productId, ?int $variantId, int $excludeId, int $productStock, ?int $variantStock): int
    {
        $other = Database::fetchOne(
            'SELECT SUM(quantity) AS total, SUM(CASE WHEN variant_id = ? THEN quantity ELSE 0 END) AS option_total
             FROM cart_items WHERE cart_id = ? AND product_id = ? AND id <> ?',
            [$variantId, $cartId, $productId, $excludeId]
        );
        $remaining = $productStock - (int) $other['total'];
        if ($variantStock !== null) {
            $remaining = min($remaining, $variantStock - (int) $other['option_total']);
        }
        return max(0, $remaining);
    }

    public function addItem(int $productId, int $quantity = 1, ?int $variantId = null, array $personalization = []): array
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1.');
        }

        $product = Database::fetchOne(
            'SELECT * FROM products WHERE id = ? AND is_active = 1 AND is_archived = 0 LIMIT 1',
            [$productId]
        );
        if (!$product) {
            throw new \InvalidArgumentException('Selected product is unavailable.');
        }

        $available = max(0, (int) $product['stock_quantity'] - (int) $product['reserved_quantity']);
        $unitPrice = product_effective_price($product);

        if ($variantId) {
            $variant = Database::fetchOne(
                'SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1 LIMIT 1',
                [$variantId, $productId]
            );
            if (!$variant) {
                throw new \InvalidArgumentException('Selected product option is invalid.');
            }
            $available = min($available, (int) $variant['stock_quantity']);
            $unitPrice = max(0.0, $unitPrice + (float) $variant['price_adjustment']);
        }

        if ($available < 1) {
            throw new \InvalidArgumentException('This item is currently out of stock.');
        }

        $isPersonalized = !empty($personalization['is_personalized']) ? 1 : 0;
        $personalizationType = $isPersonalized ? ($personalization['type'] ?? 'text') : 'none';
        if ($isPersonalized && !in_array($personalizationType, ['text', 'logo', 'both'], true)) {
            throw new \InvalidArgumentException('Choose text, a logo, or both for your engraving.');
        }
        $personalizationText = in_array($personalizationType, ['text', 'both'], true) ? trim((string) ($personalization['text'] ?? '')) : null;
        $personalizationLogo = in_array($personalizationType, ['logo', 'both'], true) ? trim((string) ($personalization['logo'] ?? '')) : null;
        if ($personalizationText === '' || mb_strlen((string) $personalizationText) > 40) {
            throw new \InvalidArgumentException('Enter 1 to 40 characters for the engraving.');
        }
        if ($personalizationLogo === '' || mb_strlen((string) $personalizationLogo) > 255) {
            throw new \InvalidArgumentException('Upload a logo for the selected engraving option.');
        }
        $personalizationFont = $isPersonalized && !empty($personalization['font']) ? trim((string) $personalization['font']) : ($isPersonalized ? 'Cinzel Serif' : null);
        $personalizationPosition = $isPersonalized && !empty($personalization['position']) ? trim((string) $personalization['position']) : ($isPersonalized ? 'Blade Center' : null);
        if (mb_strlen((string) $personalizationFont) > 50 || mb_strlen((string) $personalizationPosition) > 50) {
            throw new \InvalidArgumentException('Choose a valid engraving font and position.');
        }
        $personalizationFee = $isPersonalized ? 10.00 : 0.00;

        $cart = $this->getOrCreateCart();
        if ($isPersonalized) {
            $existing = Database::fetchOne(
                'SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ? AND (variant_id <=> ?) AND is_personalized = 1 AND (personalization_text <=> ?) AND (personalization_logo <=> ?) AND (personalization_font <=> ?) AND (personalization_position <=> ?) LIMIT 1',
                [$cart['id'], $productId, $variantId, $personalizationText, $personalizationLogo, $personalizationFont, $personalizationPosition]
            );
        } else {
            $existing = Database::fetchOne(
                'SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ? AND (variant_id <=> ?) AND is_personalized = 0 LIMIT 1',
                [$cart['id'], $productId, $variantId]
            );
        }

        $available = $this->remainingStock((int) $cart['id'], $productId, $variantId, (int) ($existing['id'] ?? 0),
            (int) $product['stock_quantity'] - (int) $product['reserved_quantity'], isset($variant) ? (int) $variant['stock_quantity'] : null);
        $newQty = $existing ? ((int) $existing['quantity'] + $quantity) : $quantity;
        if ($newQty > $available) {
            throw new \InvalidArgumentException("Only {$available} unit(s) currently available in stock.");
        }

        $now = gmdate('Y-m-d H:i:s');
        if ($existing) {
            Database::execute(
                'UPDATE cart_items SET quantity = ?, unit_price_snapshot = ?, updated_at = ? WHERE id = ?',
                [$newQty, $unitPrice, $now, $existing['id']]
            );
        } else {
            Database::insert(
                'INSERT INTO cart_items (cart_id, product_id, variant_id, quantity, unit_price_snapshot, is_personalized, personalization_type, personalization_text, personalization_logo, personalization_font, personalization_position, personalization_fee, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$cart['id'], $productId, $variantId, $newQty, $unitPrice, $isPersonalized, $personalizationType, $personalizationText, $personalizationLogo, $personalizationFont, $personalizationPosition, $personalizationFee, $now, $now]
            );
        }

        return $this->getCartSummary();
    }

    public function updateItemQuantity(int $cartItemId, int $quantity): array
    {
        $cart = $this->getOrCreateCart();
        $item = Database::fetchOne('SELECT * FROM cart_items WHERE id = ? AND cart_id = ? LIMIT 1', [$cartItemId, $cart['id']]);
        if (!$item) {
            throw new \InvalidArgumentException('Cart item not found.');
        }
        if ($quantity <= 0) {
            Database::execute('DELETE FROM cart_items WHERE id = ?', [$cartItemId]);
            return $this->getCartSummary();
        }

        $product = Database::fetchOne('SELECT stock_quantity, reserved_quantity FROM products WHERE id = ? AND is_active = 1 AND is_archived = 0', [$item['product_id']]);
        if (!$product) {
            throw new \InvalidArgumentException('Selected product is unavailable.');
        }
        if (!empty($item['variant_id'])) {
            $varStock = (int) Database::fetchColumn('SELECT stock_quantity FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1', [$item['variant_id'], $item['product_id']]);
        }
        $available = $this->remainingStock((int) $cart['id'], (int) $item['product_id'], (int) $item['variant_id'] ?: null,
            $cartItemId, (int) $product['stock_quantity'] - (int) $product['reserved_quantity'], $varStock ?? null);
        if ($quantity > $available) {
            throw new \InvalidArgumentException("Only {$available} unit(s) available in stock.");
        }

        Database::execute('UPDATE cart_items SET quantity = ?, updated_at = ? WHERE id = ?', [$quantity, gmdate('Y-m-d H:i:s'), $cartItemId]);
        return $this->getCartSummary();
    }

    public function removeItem(int $cartItemId): array
    {
        $cart = $this->getOrCreateCart();
        Database::execute('DELETE FROM cart_items WHERE id = ? AND cart_id = ?', [$cartItemId, $cart['id']]);
        return $this->getCartSummary();
    }

    public function applyCoupon(string $code): array
    {
        $cart = $this->getOrCreateCart();
        $summary = $this->getCartSummary();
        $result = (new CouponService())->validateAndCalculate($code, $summary['items'], $summary['subtotal']);
        if (!$result['valid']) {
            return ['ok' => false, 'message' => $result['message'], 'cart' => $summary];
        }
        Database::execute('UPDATE carts SET coupon_code = ?, updated_at = ? WHERE id = ?', [$result['coupon']['code'], gmdate('Y-m-d H:i:s'), $cart['id']]);
        return ['ok' => true, 'message' => $result['message'], 'cart' => $this->getCartSummary()];
    }

    public function removeCoupon(): array
    {
        $cart = $this->getOrCreateCart();
        Database::execute('UPDATE carts SET coupon_code = NULL, updated_at = ? WHERE id = ?', [gmdate('Y-m-d H:i:s'), $cart['id']]);
        return $this->getCartSummary();
    }

    public function clearCart(): void
    {
        $cart = $this->getOrCreateCart();
        Database::execute('DELETE FROM cart_items WHERE cart_id = ?', [$cart['id']]);
        Database::execute('UPDATE carts SET coupon_code = NULL WHERE id = ?', [$cart['id']]);
    }

    public function getCartSummary(?string $shippingCountry = null): array
    {
        $cart = $this->getOrCreateCart();
        $rows = Database::fetchAll(
            'SELECT ci.id AS cart_item_id, ci.product_id, ci.variant_id, ci.quantity,
                    ci.is_personalized, ci.personalization_type, ci.personalization_text, ci.personalization_logo, ci.personalization_font, ci.personalization_position, ci.personalization_fee,
                    p.name, p.slug, p.sku, p.category_id, p.subcategory_id, p.selling_price, p.sale_price, p.sale_starts_at, p.sale_ends_at,
                    p.cost_price, p.stock_quantity, p.reserved_quantity, p.weight_grams, p.age_restricted, p.restricted_countries_json,
                    p.is_active, p.is_archived,
                    pv.variant_name, pv.price_adjustment, pv.cost_adjustment, pv.sku AS variant_sku,
                    (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.id ASC LIMIT 1) AS image_path
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             LEFT JOIN product_variants pv ON pv.id = ci.variant_id
             WHERE ci.cart_id = ?
             ORDER BY ci.id ASC',
            [$cart['id']]
        );

        $items = [];
        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($rows as $r) {
            if (!(int) $r['is_active'] || (int) $r['is_archived']) {
                continue;
            }
            $isPersonalized = (int) ($r['is_personalized'] ?? 0);
            $personalizationFee = $isPersonalized ? (float) ($r['personalization_fee'] ?? 10.00) : 0.00;
            $unitPrice = product_effective_price($r) + (float) ($r['price_adjustment'] ?? 0) + $personalizationFee;
            $unitCost = (float) $r['cost_price'] + (float) ($r['cost_adjustment'] ?? 0);
            $qty = (int) $r['quantity'];
            $lineTotal = round($unitPrice * $qty, 2);

            $r['unit_price'] = round($unitPrice, 2);
            $r['unit_cost'] = round($unitCost, 2);
            $r['line_total'] = $lineTotal;
            $r['is_personalized'] = $isPersonalized;
            $r['personalization_fee'] = $personalizationFee;
            $r['personalization_type'] = $isPersonalized ? ($r['personalization_type'] ?? 'text') : 'none';
            $r['personalization_text'] = $r['personalization_text'] ?? null;
            $r['personalization_logo'] = $r['personalization_logo'] ?? null;
            $r['personalization_font'] = $r['personalization_font'] ?? null;
            $r['personalization_position'] = $r['personalization_position'] ?? null;
            $r['available_stock'] = max(0, (int) $r['stock_quantity'] - (int) $r['reserved_quantity']);
            $r['image_path'] = $r['image_path'] ?: 'assets/images/products/hunting-knife.jpg';
            $items[] = $r;
            $subtotal += $lineTotal;
            $itemCount += $qty;
        }
        $subtotal = round($subtotal, 2);

        $discountAmount = 0.0;
        $couponCode = $cart['coupon_code'] ?? null;
        $couponMessage = null;
        if (!empty($couponCode) && $subtotal > 0) {
            $cRes = (new CouponService())->validateAndCalculate((string) $couponCode, $items, $subtotal);
            if ($cRes['valid']) {
                $discountAmount = $cRes['discount'];
                $couponMessage = $cRes['message'];
            } else {
                Database::execute('UPDATE carts SET coupon_code = NULL WHERE id = ?', [$cart['id']]);
                $couponCode = null;
            }
        }

        $afterDiscount = max(0.0, round($subtotal - $discountAmount, 2));

        // Match the initial checkout destination without changing the configured rates.
        if (!$shippingCountry && $items) {
            $customerId = (int) Session::get('customer_id', 0);
            $shippingCountry = $customerId ? (\App\Models\Customer::getAddresses($customerId)[0]['country_code'] ?? 'US') : 'US';
        }
        $shippingCalc = [
            'allowed' => true,
            'reason' => null,
            'shipping_amount' => 0.0,
            'carrier' => 'Standard Insured Courier',
            'estimated_days' => '3-5 business days',
            'country_name' => 'Worldwide',
        ];
        if ($shippingCountry !== null && $shippingCountry !== '' && !empty($items)) {
            $shippingCalc = (new ShippingService())->calculateForCart($shippingCountry, $items, $afterDiscount);
        }

        $taxAmount = (new ShippingService())->calculateTax($afterDiscount);
        $grandTotal = round($afterDiscount + $shippingCalc['shipping_amount'] + $taxAmount, 2);

        // Compute required advance payment based on admin settings
        $advanceCalc = $this->calculateAdvanceRequirement($grandTotal);

        return [
            'cart_id' => (int) $cart['id'],
            'items' => $items,
            'item_count' => $itemCount,
            'subtotal' => $subtotal,
            'coupon_code' => $couponCode,
            'coupon_message' => $couponMessage,
            'discount_amount' => $discountAmount,
            'shipping_country' => $shippingCountry,
            'shipping' => $shippingCalc,
            'shipping_amount' => $shippingCalc['shipping_amount'],
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
            'advance' => $advanceCalc,
        ];
    }

    public function calculateAdvanceRequirement(float $grandTotal): array
    {
        $settings = App::settings();
        $mode = ($settings['payment_mode'] ?? 'full_advance') === 'partial_deposit' ? 'partial_deposit' : 'full_advance';
        if ($mode === 'full_advance' || $grandTotal <= 0) {
            return [
                'mode' => 'full_advance',
                'required_amount' => $grandTotal,
                'full_before_dispatch' => true,
                'label' => '100% Full Advance Payment Required',
            ];
        }

        $type = $settings['deposit_type'] ?? 'percentage';
        $val = (float) ($settings['deposit_value'] ?? 50);
        $minDeposit = (float) ($settings['deposit_min_amount'] ?? 50);
        $fullBeforeDispatch = ($settings['deposit_full_before_dispatch'] ?? '1') === '1';

        $required = $type === 'fixed'
            ? min($grandTotal, max($minDeposit, $val))
            : min($grandTotal, max($minDeposit, round($grandTotal * ($val / 100), 2)));

        return [
            'mode' => 'partial_deposit',
            'required_amount' => round($required, 2),
            'full_before_dispatch' => $fullBeforeDispatch,
            'label' => $type === 'fixed'
                ? 'Advance Deposit Required (' . money($required) . ')'
                : "Advance Deposit Required ({$val}%, min " . money($minDeposit) . ')',
        ];
    }
}

