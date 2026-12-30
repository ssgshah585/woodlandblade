<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class NewsletterController
{
    public function subscribe(Request $request): void
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($request->isAjax()) {
                Response::json(['ok' => false, 'error' => 'Please provide a valid email address.'], 422);
                return;
            }
            Session::flash('error', 'Please provide a valid email address.');
            Response::redirect($request->referer() ?: '/');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        Database::execute(
            'INSERT INTO newsletter_subscribers (email, full_name, source, consent_given, consent_ip, is_active, unsubscribed_at, created_at)
             VALUES (?, ?, ?, 1, ?, 1, NULL, ?)
             ON DUPLICATE KEY UPDATE is_active = 1, consent_given = 1, consent_ip = VALUES(consent_ip), unsubscribed_at = NULL',
            [
                $email,
                trim((string) $request->input('full_name', '')),
                trim((string) $request->input('source', 'footer')),
                $request->ip(),
                $now,
            ]
        );

        if ($request->isAjax()) {
            Response::json(['ok' => true, 'message' => 'Subscribed to Woodland Blade Forge Dispatches.']);
            return;
        }
        Session::flash('success', 'Thank you for subscribing to Woodland Blade Forge Dispatches.');
        Response::redirect($request->referer() ?: '/');
    }
}

