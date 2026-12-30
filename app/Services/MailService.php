<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\View;
use App\Libraries\SmtpMailer;

class MailService
{
    public function sendTemplate(
        string $toEmail,
        string $toName,
        string $subject,
        string $template,
        array $data = [],
        ?string $relatedEntity = null,
        string|int|null $relatedId = null
    ): array {
        $html = View::render('emails/' . $template, array_merge($data, ['subject' => $subject]), 'emails/layout');

        $cfg = config('mail');
        // Allow database SMTP overrides if stored in site_settings
        try {
            $settings = \App\Core\App::settings();
            if (isset($settings['smtp_enabled'])) {
                $cfg['enabled'] = ($settings['smtp_enabled'] === '1');
            }
            foreach (['host' => 'smtp_host', 'port' => 'smtp_port', 'encryption' => 'smtp_encryption', 'username' => 'smtp_username', 'from_email' => 'smtp_from_email', 'from_name' => 'smtp_from_name'] as $k => $sk) {
                if (!empty($settings[$sk])) {
                    $cfg[$k] = $k === 'port' ? (int) $settings[$sk] : $settings[$sk];
                }
            }
            if (!empty($settings['smtp_password'])) {
                $cfg['password'] = $settings['smtp_password'];
            }
        } catch (\Throwable) {
        }

        $mailer = new SmtpMailer();
        $result = $mailer->send($cfg, $toEmail, $toName, $subject, $html);

        Database::insert(
            'INSERT INTO email_logs (recipient_email, subject, template_name, status, error_message, related_entity, related_id, sent_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $toEmail,
                $subject,
                $template,
                $result['status'],
                $result['error'],
                $relatedEntity,
                $relatedId !== null ? (string) $relatedId : null,
                $result['status'] === 'sent' ? gmdate('Y-m-d H:i:s') : null,
                gmdate('Y-m-d H:i:s'),
            ]
        );

        return $result;
    }

    public function notifyLowStockIfNeeded(int $productId): void
    {
        $p = Database::fetchOne(
            'SELECT id, name, sku, stock_quantity, reserved_quantity, low_stock_threshold FROM products WHERE id = ? LIMIT 1',
            [$productId]
        );
        if (!$p) {
            return;
        }
        $avail = (int) $p['stock_quantity'] - (int) $p['reserved_quantity'];
        if ($avail <= (int) $p['low_stock_threshold']) {
            $adminEmail = (string) (\App\Core\App::settings()['contact_email'] ?? config('mail.admin_notify_email', 'admin@woodlandblade.com'));
            $this->sendTemplate(
                $adminEmail,
                'Woodland Blade Admin',
                "Low Stock Alert: {$p['name']} ({$p['sku']})",
                'low_stock_alert',
                ['product' => $p, 'available' => $avail],
                'product',
                $productId
            );
        }
    }
}

