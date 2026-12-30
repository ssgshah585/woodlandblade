<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Models\ShippingZone;

class ShippingService
{
    public function calculateForCart(string $countryCode, array $cartItems, float $subtotalAfterDiscount): array
    {
        $countryCode = strtoupper(trim($countryCode));
        $countriesMap = ShippingZone::getAvailableCountries();
        $countryName = $countriesMap[$countryCode] ?? $countryCode;

        // 1. Check product-specific country restrictions (bladed-item legal compliance)
        foreach ($cartItems as $item) {
            $restricted = json_decode((string) ($item['restricted_countries_json'] ?? '[]'), true);
            if (is_array($restricted)) {
                $restrictedUpper = array_map('strtoupper', $restricted);
                if (in_array($countryCode, $restrictedUpper, true)) {
                    return [
                        'allowed' => false,
                        'reason' => "Due to local import regulations, \"{$item['name']}\" cannot be shipped to {$countryName}.",
                        'shipping_amount' => 0.0,
                        'carrier' => null,
                        'estimated_days' => null,
                        'country_name' => $countryName,
                    ];
                }
            }
        }

        // 2. Match shipping zones
        $zones = ShippingZone::getActiveZones();
        $matchedZone = null;
        $fallbackZone = null;

        foreach ($zones as $zone) {
            $zoneCountries = array_map('strtoupper', (array) (json_decode((string) $zone['countries_json'], true) ?: []));
            $excluded = array_map('strtoupper', (array) (json_decode((string) ($zone['excluded_countries_json'] ?? '[]'), true) ?: []));

            if ((int) $zone['is_excluded_zone'] === 1 && in_array($countryCode, $zoneCountries, true)) {
                return [
                    'allowed' => false,
                    'reason' => "We are currently unable to ship bladed items to {$countryName} ({$zone['name']}).",
                    'shipping_amount' => 0.0,
                    'carrier' => null,
                    'estimated_days' => null,
                    'country_name' => $countryName,
                ];
            }

            if (in_array($countryCode, $excluded, true)) {
                return [
                    'allowed' => false,
                    'reason' => "Shipping to {$countryName} is restricted under {$zone['name']} policy.",
                    'shipping_amount' => 0.0,
                    'carrier' => null,
                    'estimated_days' => null,
                    'country_name' => $countryName,
                ];
            }

            if (in_array($countryCode, $zoneCountries, true)) {
                $matchedZone = $zone;
                break;
            }
            if (in_array('*', $zoneCountries, true)) {
                $fallbackZone = $zone;
            }
        }

        $zone = $matchedZone ?? $fallbackZone;
        if (!$zone) {
            return [
                'allowed' => false,
                'reason' => "No active shipping carrier route configured for {$countryName}. Please contact support for a custom freight quote.",
                'shipping_amount' => 0.0,
                'carrier' => null,
                'estimated_days' => null,
                'country_name' => $countryName,
            ];
        }

        $totalWeightGrams = 0;
        foreach ($cartItems as $item) {
            $totalWeightGrams += ((int) ($item['weight_grams'] ?? 400)) * (int) $item['quantity'];
        }
        $totalKg = $totalWeightGrams / 1000.0;

        $freeThreshold = $zone['free_shipping_threshold'] !== null ? (float) $zone['free_shipping_threshold'] : null;
        if ($freeThreshold !== null && $freeThreshold > 0 && $subtotalAfterDiscount >= $freeThreshold) {
            $cost = 0.0;
        } else {
            $cost = round((float) $zone['base_rate'] + ($totalKg * (float) $zone['per_kg_rate']), 2);
        }

        return [
            'allowed' => true,
            'reason' => null,
            'shipping_amount' => max(0.0, $cost),
            'carrier' => $zone['carrier_name'] ?: 'DHL Express Priority',
            'estimated_days' => $zone['estimated_days'] ?: '5-9 business days',
            'zone_name' => $zone['name'],
            'country_name' => $countryName,
        ];
    }

    public function calculateTax(float $taxableAmount): float
    {
        $settings = App::settings();
        $enabled = ($settings['tax_enabled'] ?? '0') === '1';
        if (!$enabled) {
            return 0.0;
        }
        $rate = max(0.0, (float) ($settings['tax_rate_percent'] ?? 0));
        return round($taxableAmount * ($rate / 100), 2);
    }
}

