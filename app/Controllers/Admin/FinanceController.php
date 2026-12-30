<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Libraries\SimplePdf;
use App\Services\AnalyticsService;
use App\Services\ProfitLossService;

class FinanceController
{
    public function pnl(Request $request): void
    {
        $preset = (string) $request->query('preset', 'this_month');
        $range = ProfitLossService::resolveDateRange($preset, $request->query('start'), $request->query('end'));
        $pnlService = new ProfitLossService();

        $statement = $pnlService->generateStatement($range['start'], $range['end']);
        $series = $pnlService->getTimeSeries($range['start'], $range['end'], $preset === 'this_year' ? 'month' : 'day');
        $byProduct = $pnlService->getProductProfitability($range['start'], $range['end']);
        $byCategory = $pnlService->getCategoryProfitability($range['start'], $range['end']);
        $byOrder = $pnlService->getOrderProfitability($range['start'], $range['end']);
        $byCampaign = (new AnalyticsService())->getTrackingLinkPerformance($range['start'], $range['end']);
        $adjustments = Database::fetchAll(
            'SELECT * FROM financial_adjustments WHERE adjustment_date BETWEEN ? AND ? ORDER BY adjustment_date DESC, id DESC',
            [$range['start'], $range['end']]
        );

        Response::html(View::render('admin/finance/pnl', [
            'pageTitle' => 'Profit & Loss Statement | Woodland Blade Admin',
            'activeNav' => 'pnl',
            'preset' => $preset,
            'range' => $range,
            'statement' => $statement,
            'series' => $series,
            'byProduct' => $byProduct,
            'byCategory' => $byCategory,
            'byOrder' => $byOrder,
            'byCampaign' => $byCampaign,
            'adjustments' => $adjustments,
        ], 'layouts/admin'));
    }

    public function revenue(Request $request): void
    {
        $preset = (string) $request->query('preset', '30d');
        $range = ProfitLossService::resolveDateRange($preset, $request->query('start'), $request->query('end'));
        $pnlService = new ProfitLossService();
        $statement = $pnlService->generateStatement($range['start'], $range['end']);
        $daily = $pnlService->getTimeSeries($range['start'], $range['end'], 'day');
        $monthly = $pnlService->getTimeSeries(gmdate('Y-01-01'), gmdate('Y-m-d'), 'month');

        Response::html(View::render('admin/finance/revenue', [
            'pageTitle' => 'Revenue Reports | Woodland Blade Admin',
            'activeNav' => 'revenue_reports',
            'preset' => $preset,
            'range' => $range,
            'statement' => $statement,
            'daily' => $daily,
            'monthly' => $monthly,
        ], 'layouts/admin'));
    }

    public function profitability(Request $request): void
    {
        $preset = (string) $request->query('preset', 'this_year');
        $range = ProfitLossService::resolveDateRange($preset, $request->query('start'), $request->query('end'));
        $pnlService = new ProfitLossService();

        Response::html(View::render('admin/finance/profitability', [
            'pageTitle' => 'Product & Category Profitability | Woodland Blade Admin',
            'activeNav' => 'profitability',
            'preset' => $preset,
            'range' => $range,
            'byProduct' => $pnlService->getProductProfitability($range['start'], $range['end']),
            'byCategory' => $pnlService->getCategoryProfitability($range['start'], $range['end']),
        ], 'layouts/admin'));
    }

    public function exports(Request $request): void
    {
        $range = ProfitLossService::resolveDateRange(
            (string) $request->query('preset', 'this_month'),
            $request->query('start'),
            $request->query('end')
        );
        Response::html(View::render('admin/finance/exports', [
            'pageTitle' => 'Financial Reports & Exports | Woodland Blade Admin',
            'activeNav' => 'financial_exports',
            'range' => $range,
        ], 'layouts/admin'));
    }

    public function addAdjustment(Request $request): void
    {
        $type = (string) $request->input('adjustment_type', 'other_income');
        $valid = ['other_income', 'bank_fee', 'tax_adjustment', 'write_off', 'other_cost'];
        if (!in_array($type, $valid, true)) {
            Session::flash('error', 'Invalid adjustment type.');
            Response::redirect('/admin/finance/profit-loss');
            return;
        }
        $amount = max(0.0, (float) $request->input('amount', 0));
        $title = trim((string) $request->input('title', ''));
        $date = trim((string) $request->input('adjustment_date', gmdate('Y-m-d')));
        if ($amount <= 0 || $title === '') {
            Session::flash('error', 'Title and positive amount are required.');
            Response::redirect('/admin/finance/profit-loss');
            return;
        }
        $adminId = (int) Session::get('admin_id');
        Database::insert(
            'INSERT INTO financial_adjustments (adjustment_type, title, amount, currency_code, exchange_rate_to_base, adjustment_date, notes, created_by, created_at)
             VALUES (?, ?, ?, "USD", 1.000000, ?, ?, ?, ?)',
            [$type, $title, $amount, $date, trim((string) $request->input('notes', '')), $adminId, gmdate('Y-m-d H:i:s')]
        );
        Security::auditLog($adminId, 'finance.adjustment_added', 'financial_adjustment', null, null, ['type' => $type, 'amount' => $amount]);
        Session::flash('success', 'Financial adjustment recorded.');
        Response::redirect('/admin/finance/profit-loss');
    }

    public function exportPnlPdf(Request $request): void
    {
        $range = ProfitLossService::resolveDateRange(
            (string) $request->query('preset', 'this_month'),
            $request->query('start'),
            $request->query('end')
        );
        $stmt = (new ProfitLossService())->generateStatement($range['start'], $range['end']);
        $s = $stmt['summary'];

        $pdf = new SimplePdf();
        $pdf->brandHeader(
            'PROFIT & LOSS STATEMENT',
            "Period: {$range['start']} to {$range['end']}",
            'Basis: Verified Paid Orders (USD Base)'
        );

        $pdf->sectionHeading('Revenue & Cost of Goods Sold');
        $pdf->keyValueRow('Gross Product Sales (Verified Orders)', money($s['gross_sales']), false, false);
        $pdf->keyValueRow('Less: Promotional Discounts', '-' . money($s['discounts']), false, true);
        $pdf->keyValueRow('Less: Returns & Refunds (' . $s['refund_count'] . ')', '-' . money($s['refunds']), false, false);
        $pdf->keyValueRow('Net Product Sales', money($s['net_product_sales']), true, true);
        $pdf->keyValueRow('Plus: Shipping Income Collected', money($s['shipping_income']), false, false);
        $pdf->keyValueRow('Total Net Revenue (Excl. Tax)', money($s['net_revenue']), true, true);
        $pdf->keyValueRow('Less: Cost of Goods Sold (Historical Snapshot)', '-' . money($s['cogs']), false, false);
        $pdf->keyValueRow('GROSS PROFIT (' . $s['gross_margin_pct'] . '%)', money($s['gross_profit']), true, true);

        $pdf->setY($pdf->y() + 10);
        $pdf->sectionHeading('Operating Expenses');
        foreach ($stmt['expense_breakdown'] as $i => $eb) {
            $pdf->keyValueRow($eb['name'], money($eb['amount']), false, $i % 2 === 0);
        }
        $pdf->keyValueRow('Outbound Carrier Costs (Shipments)', money($s['shipment_carrier_costs']), false, false);
        $pdf->keyValueRow('Bank & Transaction Fee Adjustments', money($s['bank_fees_adjustment']), false, true);
        $pdf->keyValueRow('Total Operating Expenses', money($s['total_operating_expenses']), true, false);

        $pdf->setY($pdf->y() + 10);
        $pdf->sectionHeading('Net Earnings & Cash Position');
        $pdf->keyValueRow('Other Income', money($s['other_income']), false, false);
        $pdf->keyValueRow('Other Costs / Write-offs', '-' . money($s['other_costs']), false, true);
        $pdf->keyValueRow('NET PROFIT (' . $s['net_margin_pct'] . '%)', money($s['net_profit']), true, true);
        $pdf->keyValueRow('Net Verified Cash Collected', money($s['cash_collected']), false, false);
        $pdf->keyValueRow('Awaiting Verification Pipeline (' . $s['awaiting_orders_count'] . ' orders - Excluded)', money($s['awaiting_orders_amount']), false, true);
        $pdf->keyValueRow('Inventory Acquisition Outflow (Excluded from OpEx)', money($s['excluded_inventory_acquisition']), false, false);

        Response::pdf("Woodland-Blade-PnL-{$range['start']}-to-{$range['end']}.pdf", $pdf->output());
    }

    public function exportPnlCsv(Request $request): void
    {
        $range = ProfitLossService::resolveDateRange(
            (string) $request->query('preset', 'this_month'),
            $request->query('start'),
            $request->query('end')
        );
        $stmt = (new ProfitLossService())->generateStatement($range['start'], $range['end']);
        $s = $stmt['summary'];
        $rows = [
            ['Period', "{$range['start']} to {$range['end']}"],
            ['Verified Orders Count', $s['verified_orders']],
            ['Gross Product Sales', $s['gross_sales']],
            ['Discounts', -$s['discounts']],
            ['Refunds', -$s['refunds']],
            ['Net Product Sales', $s['net_product_sales']],
            ['Shipping Income', $s['shipping_income']],
            ['Total Net Revenue', $s['net_revenue']],
            ['Cost of Goods Sold (COGS)', -$s['cogs']],
            ['Gross Profit', $s['gross_profit']],
            ['Gross Margin %', $s['gross_margin_pct']],
        ];
        foreach ($stmt['expense_breakdown'] as $eb) {
            $rows[] = ['Expense: ' . $eb['name'], -$eb['amount']];
        }
        $rows[] = ['Outbound Shipment Carrier Costs', -$s['shipment_carrier_costs']];
        $rows[] = ['Bank Fee Adjustments', -$s['bank_fees_adjustment']];
        $rows[] = ['Total Operating Expenses', -$s['total_operating_expenses']];
        $rows[] = ['Other Income', $s['other_income']];
        $rows[] = ['Other Costs', -$s['other_costs']];
        $rows[] = ['Net Profit', $s['net_profit']];
        $rows[] = ['Net Margin %', $s['net_margin_pct']];
        $rows[] = ['Net Cash Collected', $s['cash_collected']];
        $rows[] = ['Awaiting Verification Pipeline (Excluded)', $s['awaiting_orders_amount']];
        $rows[] = ['Inventory Acquisition Cash Outflow (Excluded to avoid double-count)', $s['excluded_inventory_acquisition']];

        Response::csv("woodland-blade-pnl-{$range['start']}.csv", ['Line Item', 'Amount (USD)'], $rows);
    }

    public function exportProductProfitabilityCsv(Request $request): void
    {
        $range = ProfitLossService::resolveDateRange(
            (string) $request->query('preset', 'this_year'),
            $request->query('start'),
            $request->query('end')
        );
        $rows = (new ProfitLossService())->getProductProfitability($range['start'], $range['end']);
        $out = [];
        foreach ($rows as $r) {
            $out[] = [$r['sku'], $r['product_name'], $r['units_sold'], $r['gross_revenue'], $r['total_cogs'], $r['gross_profit'], $r['margin_pct'] . '%'];
        }
        Response::csv("product-profitability-{$range['start']}.csv", ['SKU', 'Product', 'Units Sold', 'Revenue (USD)', 'COGS (USD)', 'Gross Profit (USD)', 'Margin %'], $out);
    }

    public function exportExpensesCsv(Request $request): void
    {
        $range = ProfitLossService::resolveDateRange(
            (string) $request->query('preset', 'this_month'),
            $request->query('start'),
            $request->query('end')
        );
        $rows = Database::fetchAll(
            'SELECT e.expense_date, ec.name AS category_name, e.title, e.amount, e.currency_code, e.payment_method, e.vendor_name, ec.is_cogs_excluded
             FROM expenses e JOIN expense_categories ec ON ec.id = e.expense_category_id
             WHERE e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date DESC',
            [$range['start'], $range['end']]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['expense_date'], $r['category_name'], $r['title'], $r['amount'], $r['currency_code'],
                $r['payment_method'], $r['vendor_name'], $r['is_cogs_excluded'] ? 'Excluded from OpEx (COGS Safe)' : 'Operating Expense',
            ];
        }
        Response::csv("expenses-{$range['start']}.csv", ['Date', 'Category', 'Title', 'Amount', 'Currency', 'Method', 'Vendor', 'P&L Treatment'], $out);
    }
}

