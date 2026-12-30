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
        Database::execute('CREATE TABLE IF NOT EXISTS support_inquiry_reads (
            inquiry_id BIGINT UNSIGNED PRIMARY KEY,
            read_at DATETIME NOT NULL,
            FOREIGN KEY (inquiry_id) REFERENCES contact_inquiries(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $inquiries = Database::fetchAll(
            'SELECT ci.*, ir.read_at, p.name AS product_name
             FROM contact_inquiries ci
             LEFT JOIN support_inquiry_reads ir ON ir.inquiry_id = ci.id
             LEFT JOIN products p ON p.id = ci.product_id
             ORDER BY FIELD(ci.status, "new","in_progress","replied","closed"), ci.created_at DESC LIMIT 200'
        );
        Response::html(View::render('admin/website/inquiries', [
            'pageTitle' => 'Customer & Wholesale Inquiries | Woodland Blade Admin',
            'activeNav' => 'inquiries',
            'inquiries' => $inquiries,
        ], 'layouts/admin'));
    }

    public function moderate(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        if ($request->input('action') === 'read') {
            Database::execute('INSERT IGNORE INTO support_inquiry_reads (inquiry_id, read_at)
                SELECT id, UTC_TIMESTAMP() FROM contact_inquiries WHERE id = ?', [$id]);
            Session::flash('success', 'Inquiry marked as read.');
        } elseif ($request->input('action') === 'delete') {
            Database::execute('DELETE FROM contact_inquiries WHERE id = ?', [$id]);
            Session::flash('success', 'Inquiry deleted.');
        }
        Response::redirect('/admin/website/inquiries');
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

