<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class CustomerAuthMiddleware
{
    public function handle(Request $request): bool
    {
        if (!Session::get('customer_id')) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Authentication required.', 'redirect' => url('/login')], 401);
                return false;
            }
            Session::flash('intended_url', $request->path());
            Session::flash('info', 'Please sign in to access your Woodland Blade account.');
            Response::redirect('/login');
            return false;
        }
        return true;
    }
}

