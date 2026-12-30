<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class CsrfMiddleware
{
    public function handle(Request $request): bool
    {
        if (!$request->isPost()) {
            return true;
        }

        $token = $request->input('_csrf') ?? $request->header('X-CSRF-Token');
        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            if ($request->isAjax()) {
                Response::json([
                    'error' => 'Security token expired or invalid. Please refresh the page.',
                    'csrf_expired' => true,
                ], 403);
                return false;
            }
            Session::flash('error', 'Your form session expired. Please submit again.');
            $referer = $request->referer();
            Response::redirect($referer !== '' ? $referer : '/');
            return false;
        }
        return true;
    }
}

