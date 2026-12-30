<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Setting;
use App\Models\Category;
use App\Models\Banner;
use App\Models\SocialPlatform;
use App\Services\CartService;

class App
{
    private static ?array $settingsCache = null;

    public static function boot(): void
    {
        Env::load(base_path('.env'));

        // Allow .env.local overrides strictly for CLI / localhost / LAN XAMPP development
        $hostName = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $hostOnly = explode(':', $hostName)[0];
        $serverAddr = (string) ($_SERVER['SERVER_ADDR'] ?? '');
        $isLocalContext = PHP_SAPI === 'cli'
            || in_array($hostOnly, ['localhost', '127.0.0.1', '::1', ''], true)
            || in_array($serverAddr, ['127.0.0.1', '::1'], true)
            || str_starts_with($hostOnly, '192.168.')
            || str_starts_with($hostOnly, '10.')
            || (bool) preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $hostOnly)
            || str_ends_with($hostOnly, '.local')
            || str_ends_with($hostOnly, '.test')
            || str_contains($hostOnly, 'localhost');
        if ($isLocalContext && is_file(base_path('.env.local'))) {
            Env::load(base_path('.env.local'), true);
        }

        $timezone = (string) config('app.timezone', 'UTC');
        date_default_timezone_set($timezone);

        $debug = (bool) config('app.debug', false) || $isLocalContext;
        ini_set('display_errors', $debug ? '1' : '0');
        error_reporting($debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_NOTICE));

        set_exception_handler(function (\Throwable $e) use ($debug, $isLocalContext) {
            $logLine = sprintf(
                "[%s UTC] [WoodlandBlade Exception] %s in %s:%d | URI=%s\n%s\n",
                gmdate('Y-m-d H:i:s'),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $_SERVER['REQUEST_URI'] ?? '/',
                $e->getTraceAsString()
            );
            error_log($logLine);
            $logDir = base_path('storage/logs');
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0750, true);
            }
            @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'app.log', $logLine, FILE_APPEND);

            if (PHP_SAPI === 'cli') {
                throw $e;
            }
            if (!headers_sent()) {
                http_response_code(500);
            }

            $errMsg = $e->getMessage();
            $refCode = 'WB-APP-ERR';
            $hint = 'Check storage/logs/app.log for exact diagnostic details.';
            if ($e instanceof \PDOException || str_contains($errMsg, 'Database connection failed')) {
                if (str_contains($errMsg, 'Base table or view not found') || str_contains($errMsg, 'Unknown column')) {
                    $refCode = 'WB-DB-SCHEMA';
                    $hint = 'Database schema or migration tables are missing — import database/schema.sql & migrations.';
                } else {
                    $refCode = 'WB-DB-CONN';
                    $hint = 'Database connection failed — verify DB_HOST, DB_DATABASE, DB_USERNAME & DB_PASSWORD in your .env file.';
                }
            }

            $msg = $debug ? ($errMsg . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')') : 'An unexpected server error occurred. Please try again shortly.';
            if (str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                Response::json(['error' => $msg, 'code' => $refCode], 500);
                exit;
            }
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Server Error | Woodland Blade</title></head>'
                . '<body style="background:#0C0E0D;color:#F2EDE4;font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;">'
                . '<div style="max-width:520px;text-align:center;border:1px solid rgba(196,164,106,0.25);padding:32px;border-radius:14px;background:#171A18;">'
                . '<p style="color:#C4A46A;font-size:12px;letter-spacing:0.25em;text-transform:uppercase;margin:0 0 12px;">Woodland Blade</p>'
                . '<h1 style="font-size:24px;margin:0 0 12px;">Service Temporarily Unavailable</h1>'
                . '<p style="color:#AAB2B4;font-size:14px;line-height:1.6;margin:0 0 14px;">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p style="color:#8D9698;font-size:11px;line-height:1.5;margin:0 0 20px;">Ref: ' . htmlspecialchars($refCode, ENT_QUOTES, 'UTF-8') . ' — ' . htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') . ($debug ? '<br><span style="color:#E0A868;font-family:monospace;word-break:break-all;margin-top:8px;display:inline-block;">' . htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') . '</span>' : '') . '</p>'
                . '<a href="' . htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:10px 20px;background:#C4A46A;color:#0C0E0D;text-decoration:none;border-radius:8px;font-weight:600;font-size:13px;">Return Home</a>'
                . '</div></body></html>';
            exit;
        });

        Session::start();

        // Enforce HTTPS in production if configured (proxy & Cloudflare aware)
        if (config('app.force_https', false) && PHP_SAPI !== 'cli') {
            if (!is_https_request() && isset($_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'])) {
                header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
                exit;
            }
        }
    }

    public static function shareGlobalViewData(Request $request): void
    {
        try {
            $settings = self::settings();
            $navCategories = Category::getActiveTree();
            $activeBanners = Banner::getActiveForStorefront();
            $enabledPlatforms = SocialPlatform::getEnabled();
            $cartSummary = (new CartService())->getCartSummary();
            $wishlistIds = [];
            if ($customerId = Session::get('customer_id')) {
                $rows = Database::fetchAll('SELECT product_id FROM wishlists WHERE customer_id = ?', [(int) $customerId]);
                $wishlistIds = array_map(fn($r) => (int) $r['product_id'], $rows);
            } else {
                $wishlistIds = array_map('intval', (array) Session::get('guest_wishlist', []));
            }

            View::share('siteSettings', $settings);
            View::share('navCategories', $navCategories);
            View::share('activeBanners', $activeBanners);
            View::share('enabledPlatforms', $enabledPlatforms);
            View::share('cartSummary', $cartSummary);
            View::share('wishlistIds', $wishlistIds);
            View::share('currentPath', $request->path());
            View::share('currentCustomer', Session::get('customer_user'));
            View::share('currentAdmin', Session::get('admin_user'));
        } catch (\PDOException $e) {
            $msg = $e->getMessage();
            if ($e->getCode() === '42S02' || $e->getCode() === '42S22' || str_contains($msg, 'Base table or view not found')) {
                throw $e;
            }
            View::share('siteSettings', []);
            View::share('navCategories', []);
            View::share('activeBanners', []);
            View::share('enabledPlatforms', []);
            View::share('cartSummary', ['item_count' => 0, 'items' => [], 'subtotal' => 0]);
            View::share('wishlistIds', []);
            View::share('currentPath', $request->path());
            View::share('currentCustomer', null);
            View::share('currentAdmin', null);
        } catch (\Throwable $e) {
            View::share('siteSettings', []);
            View::share('navCategories', []);
            View::share('activeBanners', []);
            View::share('enabledPlatforms', []);
            View::share('cartSummary', ['item_count' => 0, 'items' => [], 'subtotal' => 0]);
            View::share('wishlistIds', []);
            View::share('currentPath', $request->path());
            View::share('currentCustomer', null);
            View::share('currentAdmin', null);
        }
    }

    public static function settings(): array
    {
        if (self::$settingsCache !== null) {
            return self::$settingsCache;
        }
        self::$settingsCache = Setting::getAllKeyValue();
        return self::$settingsCache;
    }

    public static function clearSettingsCache(): void
    {
        self::$settingsCache = null;
    }

    /**
     * Dispatch HTTP request with automatic first-run schema/migration recovery on empty cPanel databases.
     */
    public static function dispatchWeb(): void
    {
        $request = new Request();
        $runOnce = static function () use ($request): void {
            self::shareGlobalViewData($request);
            $router = new Router();
            require base_path('routes/web.php');
            require base_path('routes/api.php');
            require base_path('routes/admin.php');
            $router->dispatch($request);
        };

        try {
            $runOnce();
        } catch (\PDOException $e) {
            $msg = $e->getMessage();
            $code = (string) $e->getCode();
            $isMissingSchema = $code === '42S02' || $code === '42S22'
                || str_contains($msg, 'Base table or view not found')
                || str_contains($msg, 'Unknown column');

            if ($isMissingSchema && \App\Services\DatabaseBootstrap::ensureSchemaReady()) {
                self::clearSettingsCache();
                $runOnce();
                return;
            }
            throw $e;
        }
    }
}

