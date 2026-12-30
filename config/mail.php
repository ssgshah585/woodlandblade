<?php
declare(strict_types=1);

return [
    'enabled' => filter_var(env('SMTP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'host' => (string) env('SMTP_HOST', ''),
    'port' => (int) env('SMTP_PORT', 587),
    'encryption' => strtolower((string) env('SMTP_ENCRYPTION', 'tls')), // tls | ssl | none
    'username' => (string) env('SMTP_USERNAME', ''),
    'password' => (string) env('SMTP_PASSWORD', ''),
    'from_email' => (string) env('SMTP_FROM_EMAIL', 'no-reply@woodlandblade.com'),
    'from_name' => (string) env('SMTP_FROM_NAME', 'Woodland Blade'),
    'admin_notify_email' => (string) env('ADMIN_NOTIFY_EMAIL', 'admin@woodlandblade.com'),
    'timeout' => 15,
];

