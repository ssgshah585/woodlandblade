<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;

class AdminUserController
{
    public function index(Request $request): void
    {
        $admins = Database::fetchAll(
            'SELECT a.id, a.full_name, a.email, a.role_id, a.is_active, a.last_login_at, a.created_at, r.name AS role_name, r.slug AS role_slug
             FROM admins a JOIN admin_roles r ON r.id = a.role_id ORDER BY a.id ASC'
        );
        $roles = Database::fetchAll('SELECT * FROM admin_roles ORDER BY id ASC');
        $permissions = Database::fetchAll('SELECT * FROM admin_permissions ORDER BY module ASC, id ASC');

        $rolePerms = [];
        foreach (Database::fetchAll('SELECT role_id, permission_id FROM admin_role_permissions') as $rp) {
            $rolePerms[(int) $rp['role_id']][] = (int) $rp['permission_id'];
        }

        Response::html(View::render('admin/settings/admin_users', [
            'pageTitle' => 'Admin Users & Role Permissions | Woodland Blade Admin',
            'activeNav' => 'admin_users',
            'admins' => $admins,
            'roles' => $roles,
            'permissions' => $permissions,
            'rolePerms' => $rolePerms,
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $name = trim((string) $request->input('full_name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $pass = (string) $request->input('password', '');
        $roleId = (int) $request->input('role_id', 2);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) {
            Session::flash('error', 'Valid name, email, and minimum 10-character password are required.');
            Response::redirect('/admin/settings/users');
            return;
        }
        if (Database::fetchOne('SELECT id FROM admins WHERE email = ?', [$email])) {
            Session::flash('error', 'An admin with this email already exists.');
            Response::redirect('/admin/settings/users');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $newId = (int) Database::insert(
            'INSERT INTO admins (role_id, full_name, email, password_hash, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, 1, ?, ?)',
            [$roleId, $name, $email, Security::hashPassword($pass), $now, $now]
        );
        Security::auditLog((int) Session::get('admin_id'), 'admin_user.created', 'admin', $newId, null, ['email' => $email, 'role_id' => $roleId]);
        Session::flash('success', "Staff administrator \"{$name}\" created.");
        Response::redirect('/admin/settings/users');
    }

    public function toggle(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id === (int) Session::get('admin_id')) {
            Session::flash('error', 'You cannot deactivate your own active administrator account.');
            Response::redirect('/admin/settings/users');
            return;
        }
        Database::execute('UPDATE admins SET is_active = 1 - is_active WHERE id = ?', [$id]);
        Security::auditLog((int) Session::get('admin_id'), 'admin_user.toggled', 'admin', $id);
        Session::flash('success', 'Administrator status updated.');
        Response::redirect('/admin/settings/users');
    }

    public function updateRolePermissions(Request $request, array $params): void
    {
        $roleId = (int) ($params['roleId'] ?? 0);
        if ($roleId === 1) {
            Session::flash('error', 'Super Administrator holds immutable full permissions.');
            Response::redirect('/admin/settings/users');
            return;
        }
        $permIds = array_map('intval', (array) $request->input('permissions', []));
        Database::transaction(function () use ($roleId, $permIds) {
            Database::execute('DELETE FROM admin_role_permissions WHERE role_id = ?', [$roleId]);
            foreach ($permIds as $pid) {
                if ($pid > 0) {
                    Database::execute('INSERT IGNORE INTO admin_role_permissions (role_id, permission_id) VALUES (?, ?)', [$roleId, $pid]);
                }
            }
        });
        Security::auditLog((int) Session::get('admin_id'), 'role_permissions.updated', 'admin_role', $roleId);
        Session::flash('success', 'Role permissions updated.');
        Response::redirect('/admin/settings/users');
    }
}

