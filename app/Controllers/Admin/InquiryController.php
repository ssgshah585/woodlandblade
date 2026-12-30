<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class InquiryController
{
    public function index(Request $request): void
    {
        $inquiries = Database::fetchAll(
            'SELECT ci.*, p.name AS product_name
             FROM contact_inquiries ci
             LEFT JOIN products p ON p.id = ci.product_id
             ORDER BY FIELD(ci.status, "new","in_progress","replied","closed"), ci.created_at DESC LIMIT 200'
        );
        Response::html(View::render('admin/website/inquiries', [
            'pageTitle' => 'Customer & Wholesale Inquiries | Woodland Blade Admin',
            'activeNav' => 'inquiries',
            'inquiries' => $inquiries,
        ], 'layouts/admin'));
    }

    public function updateStatus(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $status = in_array($request->input('status'), ['new', 'in_progress', 'replied', 'closed'], true)
            ? $request->input('status')
            : 'in_progress';
        Database::execute(
            'UPDATE contact_inquiries SET status = ?, admin_reply_notes = ?, updated_at = ? WHERE id = ?',
            [$status, trim((string) $request->input('admin_reply_notes', '')), gmdate('Y-m-d H:i:s'), $id]
        );
        Session::flash('success', 'Inquiry status updated.');
        Response::redirect('/admin/website/inquiries');
    }
}

