<?php
declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function html(string $content, int $status = 200, array $headers = []): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        self::sendSecurityHeaders();
        foreach ($headers as $name => $value) {
            header("{$name}: {$value}");
        }
        echo $content;
    }

    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        self::sendSecurityHeaders();
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function redirect(string $to, int $status = 302): void
    {
        $location = str_starts_with($to, 'http://') || str_starts_with($to, 'https://')
            ? $to
            : url($to);
        http_response_code($status);
        header('Location: ' . $location);
        exit;
    }

    public static function csv(string $filename, array $headers, iterable $rows): void
    {
        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
    }

    public static function pdf(string $filename, string $binaryContent): void
    {
        http_response_code(200);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
        header('Content-Length: ' . strlen($binaryContent));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $binaryContent;
    }

    public static function streamProtectedFile(string $absolutePath, string $mimeType, string $downloadName, bool $inline = true): void
    {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            self::notFound();
            return;
        }
        http_response_code(200);
        header('Content-Type: ' . $mimeType);
        $disposition = $inline ? 'inline' : 'attachment';
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $downloadName);
        header("Content-Disposition: {$disposition}; filename=\"{$safeName}\"");
        header('Content-Length: ' . filesize($absolutePath));
        header('Cache-Control: private, no-store, max-age=0');
        self::sendSecurityHeaders();
        readfile($absolutePath);
    }

    public static function notFound(): void
    {
        $html = View::render('storefront/pages/404', [
            'pageTitle' => 'Page Not Found | Woodland Blade',
            'metaDescription' => 'The requested page could not be located at Woodland Blade.',
        ], 'layouts/storefront');
        self::html($html, 404);
    }

    public static function forbidden(string $message = 'Access denied.'): void
    {
        $html = View::render('storefront/pages/error', [
            'code' => 403,
            'title' => 'Access Restricted',
            'message' => $message,
            'pageTitle' => '403 Access Restricted | Woodland Blade',
        ], 'layouts/storefront');
        self::html($html, 403);
    }

    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

