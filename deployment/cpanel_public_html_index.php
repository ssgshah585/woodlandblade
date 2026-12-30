<?php
declare(strict_types=1);

/**
 * WOODLAND BLADE — cPanel `public_html/index.php` Entry Point
 *
 * Instructions:
 * 1. Upload private application folders (app, config, database, routes, storage, .env)
 *    OUTSIDE public_html — for example: /home/YOUR_CPANEL_USER/woodlandblade/
 * 2. Upload everything inside `public/` into /home/YOUR_CPANEL_USER/public_html/
 * 3. Replace `public_html/index.php` with this file and update WOODLAND_PRIVATE_ROOT below.
 */

define('PUBLIC_ROOT', __DIR__);
define('APP_ROOT', dirname(__DIR__) . '/woodlandblade'); // Adjust if your private folder is named differently

if (!is_dir(APP_ROOT . '/app')) {
    http_response_code(500);
    exit('Application core directory not found. Verify APP_ROOT in public_html/index.php.');
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'functions.php';

use App\Core\App;

App::boot();
App::dispatchWeb();

