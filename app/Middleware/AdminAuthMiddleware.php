<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AdminAuthMiddleware
{
    public function handle(Request $request): bool
    {
        $adminId = Session::get('admin_id');
        if (!$adminId) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Admin authentication required.', 'redirect' => url('/admin/login')], 401);
                return false;
            }
            Response::redirect('/admin/login');
            return false;
        }

        $admin = Database::fetchOne(
            'SELECT a.*, r.slug AS role_slug, r.name AS role_name
             FROM admins a
             JOIN admin_roles r ON r.id = a.role_id
             WHERE a.id = ? AND a.is_active = 1 LIMIT 1',
            [(int) $adminId]
        );
        if (!$admin) {
            Session::remove('admin_id');
            Session::remove('admin_user');
            Response::redirect('/admin/login');
            return false;
        }

        $perms = Database::fetchAll(
            'SELECT p.permission_key FROM admin_permissions p
             JOIN admin_role_permissions arp ON arp.permission_id = p.id
             WHERE arp.role_id = ?',
            [(int) $admin['role_id']]
        );
        $admin['permissions'] = array_column($perms, 'permission_key');
        unset($admin['password_hash']);
        Session::set('admin_user', $admin);

        return true;
    }
}

