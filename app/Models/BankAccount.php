<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class BankAccount extends BaseModel
{
    protected static string $table = 'bank_accounts';

    public static function getActive(): array
    {
        return Database::fetchAll(
            'SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY display_order ASC, id ASC'
        );
    }

    public static function allForAdmin(): array
    {
        return Database::fetchAll('SELECT * FROM bank_accounts ORDER BY display_order ASC, id ASC');
    }
}

