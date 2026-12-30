<?php
declare(strict_types=1);

namespace App\Core;

class Env
{
    private static array $loadedFiles = [];
    private static array $vars = [];

    public static function load(string $filePath, bool $override = false): void
    {
        if (isset(self::$loadedFiles[$filePath])) {
            return;
        }
        self::$loadedFiles[$filePath] = true;

        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));

            if (strlen($val) >= 2) {
                $first = $val[0];
                $last = $val[strlen($val) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $val = substr($val, 1, -1);
                }
            }

            if ($override || !array_key_exists($key, self::$vars)) {
                self::$vars[$key] = $val;
                if ($override || !array_key_exists($key, $_ENV)) {
                    $_ENV[$key] = $val;
                }
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$vars)) {
            return self::$vars[$key];
        }
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }
        $val = getenv($key);
        return $val !== false ? $val : $default;
    }
}

