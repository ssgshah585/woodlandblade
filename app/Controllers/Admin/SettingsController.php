<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Helpers\Uploader;
use App\Models\BankAccount;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Services\DatabaseBackupService;
use App\Services\DemoDataService;

class SettingsController
{
    public function bankAccounts(Request $request): void
    {
        $editId = (int) $request->query('edit_bank', 0);
        $editBank = $editId > 0 ? BankAccount::find($editId) : null;
        Response::html(View::render('admin/settings/bank_accounts', [
            'pageTitle' => 'Bank Accounts & Advance Payment Modes | Woodland Blade Admin',
            'activeNav' => 'bank_accounts',
            'banks' => BankAccount::allForAdmin(),
            'editBank' => $editBank,
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function saveBankAccount(Request $request): void
    {
        $id = !empty($request->input('id')) ? (int) $request->input('id') : null;
        $bankName = trim((string) $request->input('bank_name', ''));
        $holder = trim((string) $request->input('account_holder_name', ''));
        $accNum = trim((string) $request->input('account_number', ''));
        if ($bankName === '' || $holder === '' || $accNum === '') {
            Session::flash('error', 'Bank name, account holder, and account number are required.');
            Response::redirect('/admin/settings/bank-accounts');
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $params = [
            $bankName,
            $holder,
            $accNum,
            trim((string) $request->input('iban', '')) ?: null,
            trim((string) $request->input('swift_bic', '')) ?: null,
            trim((string) $request->input('branch_name', '')) ?: null,
            strtoupper(trim((string) $request->input('currency_code', 'USD'))),
            trim((string) $request->input('instructions', '')),
            !empty($request->input('is_active')) ? 1 : 0,
            (int) $request->input('display_order', 0),
            $now,
        ];

        if ($id) {
            Database::execute(
                'UPDATE bank_accounts SET bank_name=?, account_holder_name=?, account_number=?, iban=?, swift_bic=?, branch_name=?, currency_code=?, instructions=?, is_active=?, display_order=?, updated_at=? WHERE id=?',
                array_merge($params, [$id])
            );
        } else {
            Database::insert(
                'INSERT INTO bank_accounts (bank_name, account_holder_name, account_number, iban, swift_bic, branch_name, currency_code, instructions, is_active, is_demo, display_order, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)',
                array_merge(array_slice($params, 0, 10), [$now, $now])
            );
        }
        Security::auditLog((int) Session::get('admin_id'), 'settings.bank_account_saved', 'bank_account', $id);
        Session::flash('success', 'Bank account saved.');
        Response::redirect('/admin/settings/bank-accounts');
    }

    public function savePaymentMode(Request $request): void
    {
        $mode = $request->input('payment_mode', 'full_advance') === 'partial_deposit' ? 'partial_deposit' : 'full_advance';
        Setting::setMany([
            'payment_mode' => $mode,
            'deposit_type' => $request->input('deposit_type', 'percentage') === 'fixed' ? 'fixed' : 'percentage',
            'deposit_value' => (string) max(1, (float) $request->input('deposit_value', 50)),
            'deposit_min_amount' => (string) max(1, (float) $request->input('deposit_min_amount', 50)),
            'deposit_full_before_dispatch' => !empty($request->input('deposit_full_before_dispatch')) ? '1' : '0',
        ], 'payment');
        Security::auditLog((int) Session::get('admin_id'), 'settings.payment_mode_updated', 'settings', null, null, ['payment_mode' => $mode]);
        Session::flash('success', 'Advance payment policy updated.');
        Response::redirect('/admin/settings/bank-accounts');
    }

    public function toggleBankAccount(Request $request, array $params): void
    {
        Database::execute('UPDATE bank_accounts SET is_active = 1 - is_active WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('success', 'Bank account status toggled.');
        Response::redirect('/admin/settings/bank-accounts');
    }

    public function deleteBankAccount(Request $request, array $params): void
    {
        Database::execute('DELETE FROM bank_accounts WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Bank account removed.');
        Response::redirect('/admin/settings/bank-accounts');
    }

    public function shipping(Request $request): void
    {
        Response::html(View::render('admin/settings/shipping', [
            'pageTitle' => 'Shipping & Compliance Zones | Woodland Blade Admin',
            'activeNav' => 'shipping_settings',
            'zones' => Database::fetchAll('SELECT * FROM shipping_zones ORDER BY is_excluded_zone DESC, id ASC'),
            'countries' => ShippingZone::getAvailableCountries(),
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function saveShippingZone(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $countriesRaw = trim((string) $request->input('countries_csv', '*'));
        $excludedRaw = trim((string) $request->input('excluded_csv', ''));
        $countries = array_values(array_filter(array_map('trim', explode(',', strtoupper($countriesRaw)))));
        $excluded = array_values(array_filter(array_map('trim', explode(',', strtoupper($excludedRaw)))));

        if ($name === '' || empty($countries)) {
            Session::flash('error', 'Zone name and at least one country code (or *) are required.');
            Response::redirect('/admin/settings/shipping');
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        Database::insert(
            'INSERT INTO shipping_zones (name, countries_json, excluded_countries_json, is_excluded_zone, base_rate, per_kg_rate, free_shipping_threshold, estimated_days, carrier_name, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)',
            [
                $name,
                json_encode($countries),
                json_encode($excluded),
                !empty($request->input('is_excluded_zone')) ? 1 : 0,
                max(0.0, (float) $request->input('base_rate', 0)),
                max(0.0, (float) $request->input('per_kg_rate', 0)),
                $request->input('free_shipping_threshold') !== '' ? (float) $request->input('free_shipping_threshold') : null,
                trim((string) $request->input('estimated_days', '5-9 business days')),
                trim((string) $request->input('carrier_name', 'DHL Express')),
                $now,
                $now,
            ]
        );
        Session::flash('success', "Shipping zone \"{$name}\" added.");
        Response::redirect('/admin/settings/shipping');
    }

    public function deleteShippingZone(Request $request, array $params): void
    {
        Database::execute('DELETE FROM shipping_zones WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Shipping zone removed.');
        Response::redirect('/admin/settings/shipping');
    }

    public function currency(Request $request): void
    {
        $currencies = Database::fetchAll('SELECT * FROM currency_rates ORDER BY is_default DESC, currency_code ASC');
        Response::html(View::render('admin/settings/currency', [
            'pageTitle' => 'Currency & Exchange Rates | Woodland Blade Admin',
            'activeNav' => 'currency_settings',
            'currencies' => $currencies,
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function saveCurrency(Request $request): void
    {
        $code = strtoupper(substr(trim((string) $request->input('currency_code', 'USD')), 0, 3));
        $name = trim((string) $request->input('currency_name', ''));
        $symbol = trim((string) $request->input('symbol', '$'));
        $rate = max(0.000001, (float) $request->input('exchange_rate_to_usd', 1.0));
        $isDefault = !empty($request->input('is_default')) ? 1 : 0;

        if ($isDefault) {
            Database::execute('UPDATE currency_rates SET is_default = 0');
            Setting::setMany(['default_currency' => $code], 'currency');
        }
        Database::execute(
            'INSERT INTO currency_rates (currency_code, currency_name, symbol, exchange_rate_to_usd, is_default, is_active)
             VALUES (?, ?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE currency_name = VALUES(currency_name), symbol = VALUES(symbol), exchange_rate_to_usd = VALUES(exchange_rate_to_usd), is_default = VALUES(is_default), is_active = 1',
            [$code, $name ?: $code, $symbol, $rate, $isDefault]
        );
        Session::flash('success', "Currency {$code} saved.");
        Response::redirect('/admin/settings/currency');
    }

    public function tax(Request $request): void
    {
        Response::html(View::render('admin/settings/tax', [
            'pageTitle' => 'Tax Settings | Woodland Blade Admin',
            'activeNav' => 'tax_settings',
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function saveTax(Request $request): void
    {
        Setting::setMany([
            'tax_enabled' => !empty($request->input('tax_enabled')) ? '1' : '0',
            'tax_label' => trim((string) $request->input('tax_label', 'Sales Tax / VAT')),
            'tax_rate_percent' => (string) max(0, (float) $request->input('tax_rate_percent', 0)),
        ], 'tax');
        Session::flash('success', 'Tax settings saved.');
        Response::redirect('/admin/settings/tax');
    }

    public function security(Request $request): void
    {
        $auditLogs = Database::fetchAll(
            'SELECT l.*, a.full_name AS admin_name FROM admin_audit_logs l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT 80'
        );
        $emailLogs = Database::fetchAll('SELECT * FROM email_logs ORDER BY id DESC LIMIT 60');
        Response::html(View::render('admin/settings/security', [
            'pageTitle' => 'Security, Audit Logs & Email | Woodland Blade Admin',
            'activeNav' => 'security_settings',
            'auditLogs' => $auditLogs,
            'emailLogs' => $emailLogs,
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function general(Request $request): void
    {
        Response::html(View::render('admin/settings/general', [
            'pageTitle' => 'General Store & SMTP Settings | Woodland Blade Admin',
            'activeNav' => 'general_settings',
            'settings' => App::settings(),
            'demoTotal' => DemoDataService::totalDemoCount(),
            'demoFinanceTotal' => DemoDataService::totalDemoFinancialCount(),
        ], 'layouts/admin'));
    }

    public function dataManagement(Request $request): void
    {
        Response::html(View::render('admin/settings/data_management', [
            'pageTitle' => 'Data Management & Reset Demo Financial Data | Woodland Blade Admin',
            'activeNav' => 'data_management',
            'financeSummary' => DemoDataService::getFinancialResetSummary(),
            'records' => DemoDataService::getIdentifiableFinancialRecords(),
            'backups' => DatabaseBackupService::listBackups(),
            'demoCatalogTotal' => DemoDataService::totalDemoCount(),
        ], 'layouts/admin'));
    }

    public function demoData(Request $request): void
    {
        Response::html(View::render('admin/settings/demo_data', [
            'pageTitle' => 'Demo Data Removal | Woodland Blade Admin',
            'activeNav' => 'data_management',
            'summary' => DemoDataService::getSummary(),
            'totalDemo' => DemoDataService::totalDemoCount(),
        ], 'layouts/admin'));
    }

    public function saveGeneral(Request $request): void
    {
        $pairs = [
            'site_name' => trim((string) $request->input('site_name', 'Woodland Blade')),
            'contact_email' => trim((string) $request->input('contact_email', '')),
            'contact_phone' => trim((string) $request->input('contact_phone', '')),
            'whatsapp_number' => trim((string) $request->input('whatsapp_number', '')),
            'business_address' => trim((string) $request->input('business_address', '')),
            'timezone' => trim((string) $request->input('timezone', 'America/New_York')),
            'footer_text' => trim((string) $request->input('footer_text', '')),
            'age_notice_text' => trim((string) $request->input('age_notice_text', '')),
            'maintenance_mode' => !empty($request->input('maintenance_mode')) ? '1' : '0',
            'smtp_enabled' => !empty($request->input('smtp_enabled')) ? '1' : '0',
            'smtp_host' => trim((string) $request->input('smtp_host', '')),
            'smtp_port' => trim((string) $request->input('smtp_port', '587')),
            'smtp_encryption' => trim((string) $request->input('smtp_encryption', 'tls')),
            'smtp_username' => trim((string) $request->input('smtp_username', '')),
            'smtp_from_email' => trim((string) $request->input('smtp_from_email', '')),
            'smtp_from_name' => trim((string) $request->input('smtp_from_name', 'Woodland Blade')),
        ];
        $smtpPass = (string) $request->input('smtp_password', '');
        if ($smtpPass !== '') {
            $pairs['smtp_password'] = $smtpPass;
        }

        foreach (['site_logo' => 'logo_file', 'site_favicon' => 'favicon_file'] as $settingKey => $fileKey) {
            $file = $request->file($fileKey);
            if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $up = Uploader::uploadPublicImage($file, 'media', false);
                    $pairs[$settingKey] = $up['file_path'];
                } catch (\Throwable $e) {
                    Session::flash('error', $e->getMessage());
                }
            }
        }

        Setting::setMany($pairs, 'general');
        Security::auditLog((int) Session::get('admin_id'), 'settings.general_updated', 'settings', null);
        Session::flash('success', 'Storefront and SMTP settings saved.');
        Response::redirect('/admin/settings/general');
    }

    public function purgeDemoData(Request $request): void
    {
        $returnTo = $request->input('return_to') === 'general' ? '/admin/settings/general' : '/admin/settings/demo-data';
        $confirmed = $request->input('confirm_checkbox') === '1'
            || $request->input('confirm_purge') === 'REMOVE_DEMO_DATA';

        if (!$confirmed) {
            Session::flash('error', 'Please confirm deletion before removing demonstration data.');
            Response::redirect($returnTo);
            return;
        }

        $scopesInput = $request->input('scopes');
        $singleScope = trim((string) $request->input('scope', ''));
        if (is_array($scopesInput) && !empty($scopesInput)) {
            $selectedScopes = array_map('strval', $scopesInput);
        } elseif ($singleScope !== '' && $singleScope !== 'all') {
            $selectedScopes = [$singleScope];
        } else {
            $selectedScopes = null;
        }

        $result = DemoDataService::purge($selectedScopes);
        Security::auditLog(
            (int) Session::get('admin_id'),
            'system.demo_data_purged',
            'system',
            null,
            null,
            $result
        );

        if ($result['total_deleted'] > 0) {
            Session::flash('success', "Deleted {$result['total_deleted']} demonstration record(s). All live products, orders, categories, and settings remain intact.");
        } else {
            Session::flash('info', 'No matching demonstration records were found to delete.');
        }
        Response::redirect($returnTo);
    }

    public function resetDemoFinancialData(Request $request): void
    {
        $phrase = trim((string) $request->input('confirm_phrase', ''));
        if ($phrase !== 'RESET FINANCIAL DATA') {
            Session::flash('error', 'Reset aborted: please type RESET FINANCIAL DATA exactly in capital letters to confirm.');
            Response::redirect('/admin/settings/data-management');
            return;
        }

        if (DemoDataService::totalDemoFinancialCount() === 0) {
            Session::flash('info', 'There are currently zero demo financial records (is_demo = 1) remaining. Live orders and product catalog were untouched.');
            Response::redirect('/admin/settings/data-management');
            return;
        }

        try {
            $result = DemoDataService::resetDemoFinancialData(true);
            Security::auditLog(
                (int) Session::get('admin_id'),
                'system.demo_financial_data_reset',
                'system',
                null,
                null,
                [
                    'backup_file' => $result['backup']['filename'] ?? null,
                    'deleted' => $result['deleted'],
                    'preserved' => $result['preserved'],
                ]
            );
            $bkName = $result['backup']['filename'] ?? 'backup saved';
            $delOrd = (int) ($result['deleted']['orders'] ?? 0);
            $delExp = (int) ($result['deleted']['expenses'] ?? 0);
            Session::flash(
                'success',
                "Demo financial data reset complete ({$delOrd} demo orders & {$delExp} demo expenses cleared). Pre-reset backup saved as {$bkName}. All {$result['preserved']['products']} products and {$result['preserved']['live_orders']} real order(s) remain intact."
            );
        } catch (\Throwable $e) {
            Session::flash('error', 'Reset aborted safely: ' . $e->getMessage());
        }

        Response::redirect('/admin/settings/data-management');
    }

    public function toggleFinancialDemoFlag(Request $request): void
    {
        $entity = trim((string) $request->input('entity_type', ''));
        $id = (int) $request->input('record_id', 0);
        try {
            $res = DemoDataService::toggleRecordDemoFlag($entity, $id);
            Security::auditLog(
                (int) Session::get('admin_id'),
                'system.record_demo_flag_toggled',
                $entity,
                $id,
                null,
                $res
            );
            $tagLabel = $res['is_demo'] === 1 ? 'Demo / Test' : 'Live Business';
            Session::flash('success', ucfirst($entity) . " #{$id} marked as {$tagLabel}.");
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/settings/data-management#identify-records');
    }

    public function createBackupSnapshot(Request $request): void
    {
        try {
            $bk = DatabaseBackupService::createBackup('manual_admin_snapshot');
            Security::auditLog((int) Session::get('admin_id'), 'system.database_backup_created', 'system', null, null, $bk);
            Session::flash('success', "Database backup created securely: {$bk['filename']} (" . number_format($bk['size_bytes'] / 1024, 1) . ' KB).');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/settings/data-management#backups');
    }

    public function downloadBackup(Request $request, array $params): void
    {
        $filename = (string) ($params['filename'] ?? '');
        $path = DatabaseBackupService::findBackupPath($filename);
        if (!$path) {
            Response::notFound();
            return;
        }
        Security::auditLog((int) Session::get('admin_id'), 'system.database_backup_downloaded', 'system', null, null, ['filename' => basename($path)]);
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}

