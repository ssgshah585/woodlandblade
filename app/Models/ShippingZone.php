<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ShippingZone extends BaseModel
{
    protected static string $table = 'shipping_zones';

    public static function getActiveZones(): array
    {
        return Database::fetchAll('SELECT * FROM shipping_zones WHERE is_active = 1 ORDER BY is_excluded_zone DESC, id ASC');
    }

    public static function getAvailableCountries(): array
    {
        return [
            'US' => 'United States',
            'CA' => 'Canada',
            'GB' => 'United Kingdom',
            'AU' => 'Australia',
            'DE' => 'Germany',
            'FR' => 'France',
            'NL' => 'Netherlands',
            'SE' => 'Sweden',
            'NO' => 'Norway',
            'CH' => 'Switzerland',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'NZ' => 'New Zealand',
            'AE' => 'United Arab Emirates',
            'SA' => 'Saudi Arabia',
            'JP' => 'Japan',
            'PK' => 'Pakistan',
            'SG' => 'Singapore',
        ];
    }
}

