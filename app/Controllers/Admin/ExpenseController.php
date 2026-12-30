<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Helpers\Uploader;
use App\Models\Expense;

class ExpenseController
{
    public function index(Request $request): void
    {
        $start = (string) $request->query('start', gmdate('Y-m-01'));
        $end = (string) $request->query('end', gmdate('Y-m-d'));
        $catId = (int) $request->query('category_id', 0);

        $where = ['e.expense_date BETWEEN ? AND ?'];
        $params = [$start, $end];
        if ($catId > 0) {
            $where[] = 'e.expense_category_id = ?';
            $params[] = $catId;
        }

        $expenses = Database::fetchAll(
            'SELECT e.*, ec.name AS category_name, ec.is_cogs_excluded, mc.name AS campaign_name
             FROM expenses e
             JOIN expense_categories ec ON ec.id = e.expense_category_id
             LEFT JOIN marketing_campaigns mc ON mc.id = e.marketing_campaign_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY e.expense_date DESC, e.id DESC',
            $params
        );

        $campaigns = Database::fetchAll('SELECT id, name FROM marketing_campaigns WHERE is_archived = 0 ORDER BY name ASC');
        $currencies = Database::fetchAll('SELECT currency_code, exchange_rate_to_usd FROM currency_rates WHERE is_active = 1');

        Response::html(View::render('admin/finance/expenses', [
            'pageTitle' => 'Expense Management | Woodland Blade Admin',
            'activeNav' => 'expenses',
            'expenses' => $expenses,
            'categories' => Expense::getCategories(),
            'campaigns' => $campaigns,
            'currencies' => $currencies,
            'filters' => ['start' => $start, 'end' => $end, 'category_id' => $catId],
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $title = trim((string) $request->input('title', ''));
        $amount = (float) $request->input('amount', 0);
        $catId = (int) $request->input('expense_category_id', 0);
        $date = trim((string) $request->input('expense_date', gmdate('Y-m-d')));
        $currency = strtoupper(trim((string) $request->input('currency_code', 'USD')));

        if ($title === '' || $amount <= 0 || $catId <= 0) {
            Session::flash('error', 'Expense title, category, and positive amount are required.');
            Response::redirect('/admin/finance/expenses');
            return;
        }

        $rate = (float) (Database::fetchColumn('SELECT exchange_rate_to_usd FROM currency_rates WHERE currency_code = ?', [$currency]) ?: 1.0);
        $receiptPath = null;
        $receipt = $request->file('receipt');
        if ($receipt && ($receipt['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $up = Uploader::uploadProtectedDocument($receipt, 'receipts');
                $receiptPath = $up['file_path'];
            } catch (\Throwable $e) {
                Session::flash('error', 'Receipt upload rejected: ' . $e->getMessage());
                Response::redirect('/admin/finance/expenses');
                return;
            }
        }

        $adminId = (int) Session::get('admin_id');
        $id = (int) Database::insert(
            'INSERT INTO expenses (expense_category_id, title, amount, currency_code, exchange_rate_to_base, expense_date, payment_method, vendor_name, description, receipt_path, marketing_campaign_id, is_demo, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)',
            [
                $catId,
                $title,
                $amount,
                $currency,
                $rate,
                $date,
                trim((string) $request->input('payment_method', 'Bank Transfer')),
                trim((string) $request->input('vendor_name', '')),
                trim((string) $request->input('description', '')),
                $receiptPath,
                !empty($request->input('marketing_campaign_id')) ? (int) $request->input('marketing_campaign_id') : null,
                $adminId,
                gmdate('Y-m-d H:i:s'),
                gmdate('Y-m-d H:i:s'),
            ]
        );

        Security::auditLog($adminId, 'expense.created', 'expense', $id, null, ['title' => $title, 'amount' => $amount]);
        Session::flash('success', 'Expense recorded and reflected in Profit & Loss.');
        Response::redirect('/admin/finance/expenses');
    }

    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('DELETE FROM expenses WHERE id = ?', [$id]);
        Security::auditLog((int) Session::get('admin_id'), 'expense.deleted', 'expense', $id);
        Session::flash('info', 'Expense deleted.');
        Response::redirect('/admin/finance/expenses');
    }

    public function viewReceipt(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $exp = Database::fetchOne('SELECT receipt_path FROM expenses WHERE id = ?', [$id]);
        if (!$exp || empty($exp['receipt_path'])) {
            Response::notFound();
            return;
        }
        $abs = storage_path($exp['receipt_path']);
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mime = $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : 'image/jpeg');
        Response::streamProtectedFile($abs, $mime, basename($abs), true);
    }
}

