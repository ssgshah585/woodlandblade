<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class ReviewController
{
    public function index(Request $request): void
    {
        $status = (string) $request->query('status', '');
        $where = $status !== '' ? 'WHERE r.status = ?' : '';
        $params = $status !== '' ? [$status] : [];

        $reviews = Database::fetchAll(
            "SELECT r.*, p.name AS product_name, p.slug AS product_slug
             FROM product_reviews r
             JOIN products p ON p.id = r.product_id
             {$where}
             ORDER BY FIELD(r.status, 'pending','approved','hidden'), r.created_at DESC",
            $params
        );
        Response::html(View::render('admin/reviews/index', [
            'pageTitle' => 'Product Reviews Moderation | Woodland Blade Admin',
            'activeNav' => 'reviews',
            'reviews' => $reviews,
            'filterStatus' => $status,
        ], 'layouts/admin'));
    }

    public function moderate(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $action = (string) $request->input('action', 'approve');
        $adminId = (int) Session::get('admin_id');

        if ($action === 'delete') {
            Database::execute('DELETE FROM product_reviews WHERE id = ?', [$id]);
            Session::flash('info', 'Review deleted.');
        } else {
            $newStatus = $action === 'hide' ? 'hidden' : 'approved';
            Database::execute(
                'UPDATE product_reviews SET status = ?, moderated_by = ?, moderated_at = ? WHERE id = ?',
                [$newStatus, $adminId, gmdate('Y-m-d H:i:s'), $id]
            );
            Session::flash('success', 'Review status updated to ' . $newStatus . '.');
        }
        Response::redirect('/admin/reviews');
    }
}

