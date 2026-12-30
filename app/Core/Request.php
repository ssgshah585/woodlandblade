<?php
declare(strict_types=1);

namespace App\Core;

class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $post;
    private array $files;
    private array $server;
    private ?array $jsonBody = null;

    public function __construct(
        ?string $method = null,
        ?string $uri = null,
        ?array $query = null,
        ?array $post = null,
        ?array $files = null,
        ?array $server = null
    ) {
        $this->server = $server ?? $_SERVER;
        $this->method = strtoupper($method ?? ($this->server['REQUEST_METHOD'] ?? 'GET'));
        $this->query = $query ?? $_GET;
        $this->post = $post ?? $_POST;
        $this->files = $files ?? $_FILES;
        $this->path = $this->resolvePath($uri ?? ($this->server['REQUEST_URI'] ?? '/'));
    }

    private function resolvePath(string $requestUri): string
    {
        $rawPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        $decodedPath = rawurldecode($rawPath);

        $basePath = self::detectBasePath();
        if ($basePath !== '' && $basePath !== '/') {
            $decodedBase = rawurldecode($basePath);
            if (str_starts_with($decodedPath, $decodedBase)) {
                $decodedPath = substr($decodedPath, strlen($decodedBase));
            } elseif (str_starts_with($decodedPath, $basePath)) {
                $decodedPath = substr($decodedPath, strlen($basePath));
            }
        }

        // Also handle cases where root .htaccess forwards to /public internally
        if (str_ends_with($decodedBase = rawurldecode($basePath), '/public')) {
            $parentBase = substr($decodedBase, 0, -strlen('/public'));
            if ($parentBase !== '' && str_starts_with($decodedPath, $parentBase)) {
                $decodedPath = substr($decodedPath, strlen($parentBase));
            }
        }

        $normalized = '/' . trim($decodedPath, '/');
        return $normalized === '' ? '/' : $normalized;
    }

    public static function detectBasePath(): string
    {
        $configuredUrl = (string) config('app.url', '');
        if ($configuredUrl !== '') {
            $parsedPath = parse_url($configuredUrl, PHP_URL_PATH) ?: '';
            return rtrim($parsedPath, '/');
        }

        $docRoot = str_replace('\\', '/', realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: '');
        $pubRoot = str_replace('\\', '/', realpath(defined('PUBLIC_ROOT') ? PUBLIC_ROOT : dirname(__DIR__, 2) . '/public') ?: '');

        if ($docRoot !== '' && $pubRoot !== '') {
            if (strcasecmp($docRoot, $pubRoot) === 0) {
                return '';
            }
            if (stripos($pubRoot, $docRoot) === 0) {
                $relPub = '/' . trim(substr($pubRoot, strlen($docRoot)), '/');
                $reqPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
                if (str_starts_with($reqPath, $relPub)) {
                    return str_replace(' ', '%20', $relPub);
                }
                if (str_ends_with($relPub, '/public')) {
                    $relParent = substr($relPub, 0, -strlen('/public'));
                    if ($relParent === '' || str_starts_with($reqPath, $relParent)) {
                        return str_replace(' ', '%20', $relParent);
                    }
                }
                return str_replace(' ', '%20', $relPub);
            }
        }

        return '';
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isAjax(): bool
    {
        $accept = strtolower((string) ($this->server['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string) ($this->server['HTTP_X_REQUESTED_WITH'] ?? ''));
        $contentType = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
        return $xhr === 'xmlhttprequest'
            || str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json');
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }
        return $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->json(), $this->post);
    }

    public function json(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }
        $contentType = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
        if (!str_contains($contentType, 'application/json')) {
            return $this->jsonBody = [];
        }
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return $this->jsonBody = [];
        }
        $decoded = json_decode($raw, true);
        return $this->jsonBody = is_array($decoded) ? $decoded : [];
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? $default;
    }

    public function referer(): string
    {
        return substr((string) ($this->server['HTTP_REFERER'] ?? ''), 0, 255);
    }
}
