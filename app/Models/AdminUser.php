<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AdminUser extends BaseModel
{
    protected static string $table = 'admins';

    public static function countAll(): int
    {
        return (int) Database::fetchColumn('SELECT COUNT(*) FROM admins');
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            'SELECT a.*, r.slug AS role_slug, r.name AS role_name
             FROM admins a
             JOIN admin_roles r ON r.id = a.role_id
             WHERE LOWER(a.email) = LOWER(?) LIMIT 1',
            [trim($email)]
        );
    }

    public static function getRolePermissions(int $roleId): array
    {
        $rows = Database::fetchAll(
            'SELECT p.permission_key FROM admin_permissions p
             JOIN admin_role_permissions arp ON arp.permission_id = p.id
             WHERE arp.role_id = ?',
            [$roleId]
        );
        return array_column($rows, 'permission_key');
    }
}

