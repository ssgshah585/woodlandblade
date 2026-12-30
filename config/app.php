<?php
declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Woodland Blade'),
    'env' => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'timezone' => env('APP_TIMEZONE', 'UTC'),
    'display_timezone' => env('DISPLAY_TIMEZONE', 'America/New_York'),
    'key' => env('APP_KEY', ''),
    'session_secure' => filter_var(env('SESSION_SECURE', false), FILTER_VALIDATE_BOOLEAN),
    'force_https' => filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN),
    'attribution_window_days' => max(1, (int) env('ATTRIBUTION_WINDOW_DAYS', 30)),
    'stock_reservation_hours' => max(1, (int) env('STOCK_RESERVATION_HOURS', 48)),
    'base_currency' => strtoupper((string) env('BASE_CURRENCY', 'USD')),
    'upload_max_bytes' => 5 * 1024 * 1024, // 5 MB
    'proof_max_bytes' => 8 * 1024 * 1024,  // 8 MB
];

