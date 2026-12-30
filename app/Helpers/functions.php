<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Request;
use App\Core\Session;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        return $path === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}

if (!function_exists('public_path')) {
    function public_path(string $path = ''): string
    {
        $pub = defined('PUBLIC_ROOT') ? PUBLIC_ROOT : base_path('public');
        return $path === '' ? $pub : $pub . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $loaded = [];
        $parts = explode('.', $key);
        $file = array_shift($parts);
        if (!isset($loaded[$file])) {
            $path = base_path('config/' . $file . '.php');
            $loaded[$file] = is_file($path) ? require $path : [];
        }
        $val = $loaded[$file];
        foreach ($parts as $segment) {
            if (!is_array($val) || !array_key_exists($segment, $val)) {
                return $default;
            }
            $val = $val[$segment];
        }
        return $val;
    }
}

if (!function_exists('is_https_request')) {
    function is_https_request(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        $cf = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');
        if ($cf !== '' && str_contains($cf, '"https"')) {
            return true;
        }
        return false;
    }
}

if (!function_exists('base_url')) {
    function base_url(): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }
        if (PHP_SAPI === 'cli') {
            return 'http://localhost';
        }
        $scheme = is_https_request() ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = Request::detectBasePath();
        return $scheme . '://' . $host . $basePath;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $basePath = Request::detectBasePath();
        $clean = '/' . ltrim($path, '/');
        if ($clean === '/') {
            return ($basePath !== '' ? $basePath : '') . '/';
        }
        return ($basePath !== '' ? $basePath : '') . $clean;
    }
}

if (!function_exists('full_url')) {
    function full_url(string $path = ''): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $clean = ltrim($path, '/');
        return rtrim(base_url(), '/') . ($clean !== '' ? '/' . $clean : '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        $basePath = Request::detectBasePath();
        $prefix = $basePath !== '' ? $basePath : '';
        // If running from root .htaccess forwarding into public/, prefix assets cleanly
        $fullDisk = public_path($clean);
        $v = is_file($fullDisk) ? '?v=' . substr(md5((string) filemtime($fullDisk)), 0, 8) : '';
        return $prefix . '/' . $clean . $v;
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): string
    {
        return e(Session::getOld($key, $default));
    }
}

if (!function_exists('flash')) {
    function flash(string $key): mixed
    {
        return Session::getFlash($key);
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount, string $currency = 'USD', bool $convert = false): string
    {
        $num = (float) ($amount ?? 0);
        static $rates = null;
        if ($rates === null) {
            try {
                $rows = \App\Core\Database::fetchAll('SELECT currency_code, symbol, exchange_rate_to_usd, is_default FROM currency_rates WHERE is_active = 1');
                $rates = [];
                foreach ($rows as $r) {
                    $rates[$r['currency_code']] = $r;
                }
            } catch (\Throwable) {
                $rates = ['USD' => ['symbol' => '$', 'exchange_rate_to_usd' => 1.0]];
            }
        }
        $code = strtoupper($currency ?: 'USD');
        $symbol = $rates[$code]['symbol'] ?? '$';
        if ($convert && $code !== 'USD' && !empty($rates[$code]['exchange_rate_to_usd'])) {
            $rate = (float) $rates[$code]['exchange_rate_to_usd'];
            if ($rate > 0) {
                $num = $num / $rate;
            }
        }
        $sign = $num < 0 ? '-' : '';
        return $sign . $symbol . number_format(abs($num), 2);
    }
}

if (!function_exists('active_currency')) {
    function active_currency(): string
    {
        $cur = Session::get('currency_code');
        if ($cur) {
            return (string) $cur;
        }
        try {
            $settings = \App\Core\App::settings();
            return strtoupper((string) ($settings['default_currency'] ?? config('app.base_currency', 'USD')));
        } catch (\Throwable) {
            return 'USD';
        }
    }
}

if (!function_exists('format_dt')) {
    function format_dt(?string $utcDateTime, string $format = 'M j, Y · g:i A'): string
    {
        if (empty($utcDateTime)) {
            return '—';
        }
        try {
            $tz = (string) (\App\Core\App::settings()['timezone'] ?? config('app.display_timezone', 'UTC'));
            $dt = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
            return $dt->setTimezone(new DateTimeZone($tz))->format($format);
        } catch (\Throwable) {
            return $utcDateTime;
        }
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'item-' . bin2hex(random_bytes(3));
    }
}

if (!function_exists('str_limit')) {
    function str_limit(?string $text, int $limit = 120): string
    {
        $text = trim((string) $text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
    }
}

if (!function_exists('product_effective_price')) {
    function product_effective_price(array $product): float
    {
        $selling = (float) ($product['selling_price'] ?? 0);
        $sale = isset($product['sale_price']) && $product['sale_price'] !== null && $product['sale_price'] !== ''
            ? (float) $product['sale_price']
            : null;
        if ($sale === null || $sale <= 0 || $sale >= $selling) {
            return $selling;
        }
        $now = gmdate('Y-m-d H:i:s');
        if (!empty($product['sale_starts_at']) && $product['sale_starts_at'] > $now) {
            return $selling;
        }
        if (!empty($product['sale_ends_at']) && $product['sale_ends_at'] < $now) {
            return $selling;
        }
        return $sale;
    }
}

if (!function_exists('product_discount_percent')) {
    function product_discount_percent(array $product): int
    {
        $selling = (float) ($product['selling_price'] ?? 0);
        $effective = product_effective_price($product);
        if ($selling <= 0 || $effective >= $selling) {
            return 0;
        }
        return (int) round((($selling - $effective) / $selling) * 100);
    }
}

if (!function_exists('icon')) {
    function icon(string $name, string $class = 'w-5 h-5'): string
    {
        $paths = [
            'cart' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
            'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'menu' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
            'close' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
            'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
            'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
            'check' => '<path d="M20 6 9 17l-5-5"/>',
            'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
            'alert' => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
            'truck' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
            'bank' => '<line x1="3" x2="21" y1="22" y2="22"/><line x1="6" x2="6" y1="18" y2="11"/><line x1="10" x2="10" y1="18" y2="11"/><line x1="14" x2="14" y1="18" y2="11"/><line x1="18" x2="18" y1="18" y2="11"/><polygon points="12 2 20 7 4 7"/>',
            'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
            'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
            'minus' => '<path d="M5 12h14"/>',
            'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
            'edit' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"/>',
            'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
            'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
            'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
            'printer' => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
            'chart' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="m19 9-5 5-4-4-3 3"/>',
            'dollar' => '<line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
            'package' => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
            'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
            'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
            'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
            'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
            'qr' => '<rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
            'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            'layers' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
            'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
            'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>',
            'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
            'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
            'sparkles' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>',
            'play' => '<polygon points="6 3 20 12 6 21 6 3"/>',
            'pause' => '<rect x="14" y="4" width="4" height="16" rx="1"/><rect x="6" y="4" width="4" height="16" rx="1"/>',
            'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'paperclip' => '<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>',
            'send' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
            'maximize' => '<path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="m21 3-7 7"/><path d="m3 21 7-7"/>',
            'history' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
        ];
        $body = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';
        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
    }
}

if (!function_exists('brand_monogram_html')) {
    function brand_monogram_html(array $settings = [], string $sizeClass = 'h-10 w-10'): string
    {
        if (empty($settings)) {
            try {
                $settings = \App\Core\App::settings();
            } catch (\Throwable) {
                $settings = [];
            }
        }
        $mode = $settings['monogram_mode'] ?? 'svg_crest';
        $siteName = $settings['site_name'] ?? 'Woodland Blade';

        if ($mode === 'initials_badge') {
            $initials = strtoupper(substr(trim((string) ($settings['monogram_initials'] ?? 'WB')), 0, 4)) ?: 'WB';
            return '<span class="' . e($sizeClass) . ' inline-flex items-center justify-center rounded-lg border border-gold/50 bg-gradient-to-br from-forest to-obsidian font-serif text-sm sm:text-base font-bold tracking-widest text-gold shadow-inner shrink-0">'
                . e($initials) . '</span>';
        }

        if ($mode === 'uploaded_image' && !empty($settings['monogram_image'])) {
            return '<img src="' . e(asset($settings['monogram_image'])) . '" alt="' . e($siteName) . ' Monogram" class="' . e($sizeClass) . ' rounded-lg border border-gold/30 object-contain bg-obsidian p-0.5 shrink-0">';
        }

        $logo = !empty($settings['site_logo']) ? asset($settings['site_logo']) : asset('assets/images/brand/logo-mark.svg');
        return '<img src="' . e($logo) . '" alt="' . e($siteName) . ' Monogram" class="' . e($sizeClass) . ' rounded-lg border border-gold/30 object-contain bg-obsidian p-0.5 shrink-0">';
    }
}

if (!function_exists('has_top_announcement_banner')) {
    function has_top_announcement_banner(array $banners = []): bool
    {
        foreach ($banners as $b) {
            $pos = $b['position'] ?? '';
            if (($pos === 'above_header' || $pos === 'both') && !empty($b['messages'])) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('header_social_platforms')) {
    /**
     * Resolve enabled social/Etsy links configured for the below-navigation strip,
     * preserving Admin display_order sorting and explicit toggle selections.
     */
    function header_social_platforms(array $enabledPlatforms = [], array $settings = []): array
    {
        if (($settings['social_bar_enabled'] ?? '1') !== '1') {
            return [];
        }

        $defaultKeys = ['instagram', 'facebook', 'pinterest', 'etsy'];
        if (array_key_exists('social_bar_keys', $settings)) {
            $decoded = json_decode((string) $settings['social_bar_keys'], true);
            $allowedKeys = is_array($decoded) ? array_values(array_map('strval', $decoded)) : $defaultKeys;
        } else {
            $allowedKeys = $defaultKeys;
        }

        if (empty($allowedKeys)) {
            return [];
        }

        $out = [];
        foreach ($enabledPlatforms as $pl) {
            $key = (string) ($pl['platform_key'] ?? '');
            if ($key !== '' && in_array($key, $allowedKeys, true) && !empty($pl['url'])) {
                $out[] = $pl;
            }
        }
        return $out;
    }
}

if (!function_exists('social_brand_icon')) {
    function social_brand_icon(string $platformKey, string $class = 'w-4 h-4'): string
    {
        $k = strtolower(trim($platformKey));
        if ($k === 'instagram') {
            return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<rect x="2.75" y="2.75" width="18.5" height="18.5" rx="5.25"/>'
                . '<circle cx="12" cy="12" r="4.2"/>'
                . '<circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none"/>'
                . '</svg>';
        }
        if ($k === 'facebook') {
            return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                . '<path d="M13.68 21.5v-8.66h2.9l.44-3.38h-3.34V7.3c0-.98.27-1.65 1.67-1.65h1.79V2.63c-.31-.04-1.37-.13-2.6-.13-2.58 0-4.34 1.57-4.34 4.46v2.5H7.28v3.38h2.92v8.66h3.48z"/>'
                . '</svg>';
        }
        if ($k === 'pinterest') {
            return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                . '<path d="M12.14 2C6.83 2 3.8 5.45 3.8 9.21c0 1.75.99 3.92 2.57 4.61.24.11.37.06.42-.16.04-.17.27-1.08.37-1.5.03-.13.02-.25-.09-.38-.52-.63-.94-1.79-.94-2.87 0-2.77 2.09-5.45 5.65-5.45 3.07 0 5.21 2.09 5.21 5.08 0 3.38-1.71 5.73-3.94 5.73-1.23 0-2.16-1.02-1.86-2.27.35-1.5 1.04-3.11 1.04-4.19 0-.97-.52-1.77-1.59-1.77-1.26 0-2.28 1.3-2.28 3.05 0 1.11.38 1.86.38 1.86l-1.51 6.38c-.39 1.66-.06 3.7.04 3.9.03.09.14.12.2.05.11-.14 1.44-2.14 1.81-3.57.15-.56.78-3 .78-3 .41.78 1.61 1.44 2.88 1.44 3.79 0 6.53-3.49 6.53-7.82C21.02 5.49 17.53 2 12.14 2z"/>'
                . '</svg>';
        }
        if ($k === 'etsy') {
            return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                . '<path d="M16.92 15.86c-.3 1.74-.82 2.57-2.43 2.57H10.9c-.85 0-1.02-.34-1.02-1.06v-4.66h2.77c1.14 0 1.54.39 1.74 1.74h.87V9.41h-.87c-.21 1.32-.6 1.71-1.74 1.71H9.88V6.21c0-.49.14-.64.75-.64h3.22c1.56 0 2.09.51 2.41 2.49h.95l-.17-3.68H5.8v.88c1.49.15 1.72.37 1.72 1.71v10.02c0 1.34-.23 1.56-1.72 1.71v.9h11.68l.43-4.08h-.99z"/>'
                . '</svg>';
        }
        if ($k === 'tiktok') {
            return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                . '<path d="M16.6 5.82s.51.5 0 0A4.278 4.278 0 0 1 15.54 3h-3.09v12.4a2.592 2.592 0 0 1-2.59 2.5c-1.42 0-2.6-1.16-2.6-2.6 0-1.72 1.66-3.01 3.37-2.48V9.66c-3.45-.46-6.47 2.22-6.47 5.64 0 3.33 2.76 5.7 5.69 5.7 3.14 0 5.69-2.55 5.69-5.7V9.01a7.35 7.35 0 0 0 4.3 1.38V7.3s-1.88.09-3.24-1.48z"/>'
                . '</svg>';
        }
        if ($k === 'youtube') {
            return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
                . '<path d="M21.58 7.19a2.75 2.75 0 0 0-1.94-1.95C17.93 4.78 12 4.78 12 4.78s-5.93 0-7.64.46A2.75 2.75 0 0 0 2.42 7.19C1.96 8.91 1.96 12.5 1.96 12.5s0 3.59.46 5.31a2.75 2.75 0 0 0 1.94 1.95c1.71.46 7.64.46 7.64.46s5.93 0 7.64-.46a2.75 2.75 0 0 0 1.94-1.95c.46-1.72.46-5.31.46-5.31s0-3.59-.46-5.31ZM10 15.65v-6.3l5.5 3.15-5.5 3.15Z"/>'
                . '</svg>';
        }

        return icon('globe', $class);
    }
}

if (!function_exists('current_customer')) {
    function current_customer(): ?array
    {
        try {
            $cid = (int) \App\Core\Session::get('customer_id');
            if ($cid > 0) {
                return \App\Models\Customer::find($cid);
            }
        } catch (\Throwable) {}
        return null;
    }
}

if (!function_exists('current_admin')) {
    function current_admin(): ?array
    {
        try {
            $aid = (int) \App\Core\Session::get('admin_id');
            if ($aid > 0) {
                return \App\Models\AdminUser::find($aid);
            }
        } catch (\Throwable) {}
        return null;
    }
}


