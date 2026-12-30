<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Helpers\Validator;
use App\Models\Customer;
use App\Services\CartService;
use App\Services\MailService;

class AuthController
{
    public function showLogin(Request $request): void
    {
        if (Session::has('customer_id')) {
            Response::redirect('/account');
            return;
        }
        Response::html(View::render('storefront/auth/login', [
            'pageTitle' => 'Sign In | Woodland Blade',
        ], 'layouts/storefront'));
    }

    public function login(Request $request): void
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $ip = $request->ip();

        if (!Security::checkLoginRateLimit('customer', $email, $ip, 6, 15)) {
            Session::flash('error', 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.');
            Response::redirect('/login');
            return;
        }

        $customer = Customer::findByEmail($email);
        if (!$customer || !(int) $customer['is_active'] || !Security::verifyPassword($password, $customer['password_hash'])) {
            Security::recordLoginAttempt('customer', $email, $ip, false);
            Session::flashOld(['email' => $email]);
            Session::flash('error', 'Invalid email address or password.');
            Response::redirect('/login');
            return;
        }

        Security::recordLoginAttempt('customer', $email, $ip, true);
        Session::regenerate();

        $custId = (int) $customer['id'];
        unset($customer['password_hash']);
        Session::set('customer_id', $custId);
        Session::set('customer_user', $customer);
        Database::execute('UPDATE customers SET last_login_at = ? WHERE id = ?', [gmdate('Y-m-d H:i:s'), $custId]);

        // Merge guest cart & wishlist
        (new CartService())->mergeGuestCartOnLogin($custId);
        $guestWish = (array) Session::get('guest_wishlist', []);
        foreach ($guestWish as $pid) {
            Database::execute('INSERT IGNORE INTO wishlists (customer_id, product_id) VALUES (?, ?)', [$custId, (int) $pid]);
        }
        Session::remove('guest_wishlist');

        $intended = Session::getFlash('intended_url') ?: '/account';
        Session::flash('success', 'Welcome back, ' . $customer['full_name'] . '.');
        Response::redirect($intended);
    }

    public function showRegister(Request $request): void
    {
        if (Session::has('customer_id')) {
            Response::redirect('/account');
            return;
        }
        Response::html(View::render('storefront/auth/register', [
            'pageTitle' => 'Create Account | Woodland Blade',
        ], 'layouts/storefront'));
    }

    public function register(Request $request): void
    {
        $input = $request->all();
        $errors = Validator::validate($input, [
            'full_name' => 'required|min:2|max:120',
            'email' => 'required|email|max:160',
            'password' => 'required|min:8|max:100',
        ]);

        if (($input['password'] ?? '') !== ($input['password_confirmation'] ?? '')) {
            $errors['password_confirmation'][] = 'Passwords do not match.';
        }
        if (Customer::findByEmail((string) ($input['email'] ?? ''))) {
            $errors['email'][] = 'An account with this email already exists.';
        }

        if (!empty($errors)) {
            Session::flashOld($input);
            Session::flash('form_errors', Validator::firstErrors($errors));
            Session::flash('error', 'Please review the highlighted fields.');
            Response::redirect('/register');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $custId = (int) Database::insert(
            'INSERT INTO customers (full_name, email, phone, password_hash, is_active, marketing_opt_in, last_login_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)',
            [
                trim((string) $input['full_name']),
                strtolower(trim((string) $input['email'])),
                trim((string) ($input['phone'] ?? '')),
                Security::hashPassword((string) $input['password']),
                !empty($input['marketing_opt_in']) ? 1 : 0,
                $now,
                $now,
                $now,
            ]
        );

        Session::regenerate();
        $cust = Customer::find($custId);
        unset($cust['password_hash']);
        Session::set('customer_id', $custId);
        Session::set('customer_user', $cust);
        (new CartService())->mergeGuestCartOnLogin($custId);

        Session::flash('success', 'Your Woodland Blade collector account has been created.');
        Response::redirect('/account');
    }

    public function logout(Request $request): void
    {
        Session::remove('customer_id');
        Session::remove('customer_user');
        Session::regenerate();
        Session::flash('info', 'You have signed out safely.');
        Response::redirect('/');
    }

    public function showForgotPassword(Request $request): void
    {
        Response::html(View::render('storefront/auth/forgot_password', [
            'pageTitle' => 'Reset Password | Woodland Blade',
        ], 'layouts/storefront'));
    }

    public function sendResetLink(Request $request): void
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $customer = Customer::findByEmail($email);

        if ($customer) {
            $rawToken = Security::randomToken(24);
            $hash = hash('sha256', $rawToken);
            $expires = gmdate('Y-m-d H:i:s', time() + 3600);
            Database::insert(
                'INSERT INTO password_reset_tokens (user_type, email, token_hash, expires_at, created_at) VALUES ("customer", ?, ?, ?, ?)',
                [$email, $hash, $expires, gmdate('Y-m-d H:i:s')]
            );
            $resetUrl = full_url('/reset-password?token=' . $rawToken . '&email=' . urlencode($email));
            try {
                (new MailService())->sendTemplate(
                    $email,
                    $customer['full_name'],
                    'Reset Your Woodland Blade Password',
                    'password_reset',
                    ['name' => $customer['full_name'], 'resetUrl' => $resetUrl],
                    'customer',
                    $customer['id']
                );
            } catch (\Throwable) {
            }
        }

        // Neutral response preventing email enumeration
        Session::flash('success', 'If an account matches that email address, password reset instructions have been processed.');
        Response::redirect('/forgot-password');
    }

    public function showResetForm(Request $request): void
    {
        Response::html(View::render('storefront/auth/reset_password', [
            'pageTitle' => 'Choose New Password | Woodland Blade',
            'token' => (string) $request->query('token', ''),
            'email' => (string) $request->query('email', ''),
        ], 'layouts/storefront'));
    }

    public function resetPassword(Request $request): void
    {
        $token = (string) $request->input('token', '');
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');

        if (strlen($password) < 8 || $password !== $confirm) {
            Session::flash('error', 'Password must be at least 8 characters and match confirmation.');
            Response::redirect('/reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
            return;
        }

        $hash = hash('sha256', $token);
        $rec = Database::fetchOne(
            'SELECT * FROM password_reset_tokens WHERE user_type = "customer" AND email = ? AND token_hash = ? AND used_at IS NULL AND expires_at >= ? ORDER BY id DESC LIMIT 1',
            [$email, $hash, gmdate('Y-m-d H:i:s')]
        );

        if (!$rec) {
            Session::flash('error', 'This password reset link is invalid or has expired.');
            Response::redirect('/forgot-password');
            return;
        }

        Database::execute('UPDATE customers SET password_hash = ?, updated_at = ? WHERE LOWER(email) = ?', [
            Security::hashPassword($password),
            gmdate('Y-m-d H:i:s'),
            $email,
        ]);
        Database::execute('UPDATE password_reset_tokens SET used_at = ? WHERE id = ?', [gmdate('Y-m-d H:i:s'), $rec['id']]);

        Session::flash('success', 'Your password has been updated. You may now sign in.');
        Response::redirect('/login');
    }
}

