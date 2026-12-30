<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;
use App\Core\Session;

class Security
{
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function randomToken(int $bytes = 24): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function checkLoginRateLimit(string $scope, string $identifier, string $ip, int $maxAttempts = 6, int $windowMinutes = 15): bool
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($windowMinutes * 60));
        $count = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND success = 0 AND attempted_at >= ? AND (ip_address = ? OR identifier = ?)',
            [$scope, $cutoff, $ip, strtolower($identifier)]
        );
        return $count < $maxAttempts;
    }

    public static function recordLoginAttempt(string $scope, string $identifier, string $ip, bool $success): void
    {
        Database::insert(
            'INSERT INTO login_attempts (scope, identifier, ip_address, success, attempted_at) VALUES (?, ?, ?, ?, ?)',
            [$scope, strtolower($identifier), $ip, $success ? 1 : 0, gmdate('Y-m-d H:i:s')]
        );
    }

    public static function adminHasPermission(string $permissionKey): bool
    {
        $admin = Session::get('admin_user');
        if (!$admin) {
            return false;
        }
        if (($admin['role_slug'] ?? '') === 'super_admin') {
            return true;
        }
        $perms = (array) ($admin['permissions'] ?? []);
        return in_array($permissionKey, $perms, true);
    }

    public static function auditLog(?int $adminId, string $action, ?string $entityType = null, string|int|null $entityId = null, ?array $oldValues = null, ?array $newValues = null): void
    {
        try {
            Database::insert(
                'INSERT INTO admin_audit_logs (admin_id, action, entity_type, entity_id, old_values_json, new_values_json, ip_address, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $adminId,
                    $action,
                    $entityType,
                    $entityId !== null ? (string) $entityId : null,
                    $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                    $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                    substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        } catch (\Throwable) {
            // Never break primary flow if audit write fails
        }
    }

    public static function sanitizeHtml(string $html): string
    {
        // Strip script/style/iframe/on* handlers for admin CMS HTML safety
        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(["\']).*?\1/is', '', $html) ?? '';
        $html = preg_replace('/href\s*=\s*(["\'])\s*javascript:.*?\1/is', 'href="#"', $html) ?? '';
        return $html;
    }

    public static function isSafeHexColor(?string $color, string $fallback = '#183A2C'): string
    {
        $color = trim((string) $color);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtoupper($color) : $fallback;
    }

    /**
     * Encrypt sensitive server-side credentials (such as AI API keys) before storing in DB.
     */
    public static function encryptSecret(string $plainText): string
    {
        $plainText = trim($plainText);
        if ($plainText === '') {
            return '';
        }
        $secretSeed = (string) config('app.key', '');
        if ($secretSeed === '') {
            $secretSeed = __FILE__ . '|' . php_uname('n');
        }
        $key = hash('sha256', 'wb-secret:' . $secretSeed, true);

        if (function_exists('openssl_encrypt') && in_array('aes-256-cbc', openssl_get_cipher_methods(), true)) {
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($plainText, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            if ($cipher !== false) {
                $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
                return 'v1:' . base64_encode($iv . $mac . $cipher);
            }
        }

        // Portable HMAC-tagged fallback when OpenSSL AES is unavailable
        $payload = base64_encode($plainText);
        $sig = hash_hmac('sha256', $payload, $key);
        return 'v0:' . $sig . '.' . $payload;
    }

    public static function decryptSecret(?string $encoded): string
    {
        $encoded = trim((string) $encoded);
        if ($encoded === '') {
            return '';
        }
        $secretSeed = (string) config('app.key', '');
        if ($secretSeed === '') {
            $secretSeed = __FILE__ . '|' . php_uname('n');
        }
        $key = hash('sha256', 'wb-secret:' . $secretSeed, true);

        if (str_starts_with($encoded, 'v1:') && function_exists('openssl_decrypt')) {
            $raw = base64_decode(substr($encoded, 3), true);
            if ($raw === false || strlen($raw) < 49) {
                return '';
            }
            $iv = substr($raw, 0, 16);
            $mac = substr($raw, 16, 32);
            $cipher = substr($raw, 48);
            $calc = hash_hmac('sha256', $iv . $cipher, $key, true);
            if (!hash_equals($mac, $calc)) {
                return '';
            }
            $dec = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            return $dec !== false ? $dec : '';
        }

        if (str_starts_with($encoded, 'v0:')) {
            $parts = explode('.', substr($encoded, 3), 2);
            if (count($parts) === 2) {
                $calc = hash_hmac('sha256', $parts[1], $key);
                if (hash_equals($calc, $parts[0])) {
                    $dec = base64_decode($parts[1], true);
                    return $dec !== false ? $dec : '';
                }
            }
        }

        return '';
    }
}

