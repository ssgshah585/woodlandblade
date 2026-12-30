<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Coupon extends BaseModel
{
    protected static string $table = 'coupons';

    public static function findByCode(string $code): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM coupons WHERE UPPER(code) = UPPER(?) LIMIT 1',
            [trim($code)]
        );
    }
}

