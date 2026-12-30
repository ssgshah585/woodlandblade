<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Expense extends BaseModel
{
    protected static string $table = 'expenses';

    public static function getCategories(): array
    {
        return Database::fetchAll('SELECT * FROM expense_categories ORDER BY display_order ASC, id ASC');
    }
}

