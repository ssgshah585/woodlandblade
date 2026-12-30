<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Helpers\Validator;
use App\Models\AdminUser;

class AdminAuthController
{
    public function showSetup(Request $request): void
    {
        if (AdminUser::countAll() > 0) {
            Response::redirect('/admin/login');
            return;
        }
        Response::html(View::render('admin/setup', [
            'pageTitle' => 'Initial Administrator Setup | Woodland Blade',
        ]));
    }

    public function completeSetup(Request $request): void
    {
        if (AdminUser::countAll() > 0) {
            Response::forbidden('Initial administrator setup is already completed.');
            return;
        }

        $input = $request->all();
        $errors = Validator::validate($input, [
            'full_name' => 'required|min:2|max:120',
            'email' => 'required|email|max:160',
            'password' => 'required|min:10|max:100',
        ]);
        if (($input['password'] ?? '') !== ($input['password_confirmation'] ?? '')) {
            $errors['password_confirmation'][] = 'Passwords do not match.';
        }

        if (!empty($errors)) {
            Session::flashOld($input);
            Session::flash('form_errors', Validator::firstErrors($errors));
            Session::flash('error', 'Please fix the highlighted errors (minimum 10-character password required).');
            Response::redirect('/admin/setup');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $adminId = (int) Database::insert(
            'INSERT INTO admins (role_id, full_name, email, password_hash, is_active, created_at, updated_at)
             VALUES (1, ?, ?, ?, 1, ?, ?)',
            [
                trim((string) $input['full_name']),
                strtolower(trim((string) $input['email'])),
                Security::hashPassword((string) $input['password']),
                $now,
                $now,
            ]
        );

        Security::auditLog($adminId, 'admin.initial_setup', 'admin', $adminId, null, ['email' => strtolower(trim((string) $input['email']))]);
        Session::flash('success', 'Super Administrator account created. Please sign in below.');
        Response::redirect('/admin/login');
    }

    public function showLogin(Request $request): void
    {
        if (AdminUser::countAll() === 0) {
            Response::redirect('/admin/setup');
            return;
        }
        if (Session::has('admin_id')) {
            Response::redirect('/admin');
            return;
        }
        Response::html(View::render('admin/login', [
            'pageTitle' => 'Admin Sign In | Woodland Blade',
        ]));
    }

    public function login(Request $request): void
    {
        if (AdminUser::countAll() === 0) {
            Response::redirect('/admin/setup');
            return;
        }

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $ip = $request->ip();

        if (!Security::checkLoginRateLimit('admin', $email, $ip, 5, 15)) {
            Session::flash('error', 'Too many failed login attempts. Access temporarily locked for 15 minutes.');
            Response::redirect('/admin/login');
            return;
        }

        $admin = AdminUser::findByEmail($email);
        if (!$admin || !(int) $admin['is_active'] || !Security::verifyPassword($password, $admin['password_hash'])) {
            Security::recordLoginAttempt('admin', $email, $ip, false);
            Session::flashOld(['email' => $email]);
            Session::flash('error', 'Invalid administrator credentials.');
            Response::redirect('/admin/login');
            return;
        }

        Security::recordLoginAttempt('admin', $email, $ip, true);
        Session::regenerate();

        $adminId = (int) $admin['id'];
        $admin['permissions'] = AdminUser::getRolePermissions((int) $admin['role_id']);
        unset($admin['password_hash']);

        Session::set('admin_id', $adminId);
        Session::set('admin_user', $admin);

        Database::execute(
            'UPDATE admins SET last_login_at = ?, last_login_ip = ?, failed_login_attempts = 0 WHERE id = ?',
            [gmdate('Y-m-d H:i:s'), $ip, $adminId]
        );
        Security::auditLog($adminId, 'admin.login', 'admin', $adminId);

        Response::redirect('/admin');
    }

    public function logout(Request $request): void
    {
        $adminId = Session::get('admin_id');
        if ($adminId) {
            Security::auditLog((int) $adminId, 'admin.logout', 'admin', (int) $adminId);
        }
        Session::remove('admin_id');
        Session::remove('admin_user');
        Session::regenerate();
        Session::flash('info', 'Administrator session ended.');
        Response::redirect('/admin/login');
    }
}

