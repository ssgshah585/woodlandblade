<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Coupon;

class CouponService
{
    public function validateAndCalculate(string $code, array $cartItems, float $subtotal): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['valid' => false, 'message' => 'Please enter a coupon code.', 'discount' => 0.0, 'coupon' => null];
        }

        $coupon = Coupon::findByCode($code);
        if (!$coupon || !(int) $coupon['is_active']) {
            return ['valid' => false, 'message' => 'Coupon code is invalid or inactive.', 'discount' => 0.0, 'coupon' => null];
        }

        $now = gmdate('Y-m-d H:i:s');
        if (!empty($coupon['starts_at']) && $coupon['starts_at'] > $now) {
            return ['valid' => false, 'message' => 'This promotion has not started yet.', 'discount' => 0.0, 'coupon' => null];
        }
        if (!empty($coupon['expires_at']) && $coupon['expires_at'] < $now) {
            return ['valid' => false, 'message' => 'This coupon code has expired.', 'discount' => 0.0, 'coupon' => null];
        }
        if (!empty($coupon['usage_limit']) && (int) $coupon['usage_count'] >= (int) $coupon['usage_limit']) {
            return ['valid' => false, 'message' => 'This coupon has reached its maximum usage limit.', 'discount' => 0.0, 'coupon' => null];
        }
        if ($subtotal < (float) $coupon['min_order_amount']) {
            return [
                'valid' => false,
                'message' => 'Minimum order amount of ' . money((float) $coupon['min_order_amount']) . ' is required for this coupon.',
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        // Compute eligible subtotal based on applies_to restriction
        $appliesTo = $coupon['applies_to'] ?? 'all';
        $targetIds = json_decode((string) ($coupon['target_ids_json'] ?? '[]'), true);
        $targetIds = is_array($targetIds) ? array_map('intval', $targetIds) : [];

        $eligibleSubtotal = 0.0;
        if ($appliesTo === 'all') {
            $eligibleSubtotal = $subtotal;
        } else {
            foreach ($cartItems as $item) {
                if ($appliesTo === 'products' && in_array((int) $item['product_id'], $targetIds, true)) {
                    $eligibleSubtotal += (float) $item['line_total'];
                } elseif ($appliesTo === 'categories' && (in_array((int) $item['category_id'], $targetIds, true) || in_array((int) ($item['subcategory_id'] ?? 0), $targetIds, true))) {
                    $eligibleSubtotal += (float) $item['line_total'];
                }
            }
        }

        if ($eligibleSubtotal <= 0) {
            return ['valid' => false, 'message' => 'This coupon does not apply to the items currently in your cart.', 'discount' => 0.0, 'coupon' => null];
        }

        if ($coupon['discount_type'] === 'percentage') {
            $discount = round($eligibleSubtotal * ((float) $coupon['discount_value'] / 100), 2);
        } else {
            $discount = min($eligibleSubtotal, round((float) $coupon['discount_value'], 2));
        }

        if (!empty($coupon['max_discount_amount']) && (float) $coupon['max_discount_amount'] > 0) {
            $discount = min($discount, (float) $coupon['max_discount_amount']);
        }
        $discount = max(0.0, min($subtotal, round($discount, 2)));

        return [
            'valid' => true,
            'message' => "Coupon {$coupon['code']} applied (" . ($coupon['discount_type'] === 'percentage' ? (float) $coupon['discount_value'] . '% off' : money((float) $coupon['discount_value']) . ' off') . ').',
            'discount' => $discount,
            'coupon' => $coupon,
        ];
    }
}

