<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $cfg = config('database');
        $hostsToTry = [$cfg['host']];
        if ($cfg['host'] === '127.0.0.1') {
            $hostsToTry[] = 'localhost';
        } elseif ($cfg['host'] === 'localhost') {
            $hostsToTry[] = '127.0.0.1';
        }

        $lastErr = null;
        foreach ($hostsToTry as $tryHost) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $tryHost,
                $cfg['port'],
                $cfg['database'],
                $cfg['charset']
            );
            try {
                $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    (PHP_VERSION_ID >= 80400 ? \Pdo\Mysql::ATTR_INIT_COMMAND : PDO::MYSQL_ATTR_INIT_COMMAND) => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+00:00'",
                ]);
                // Ensure MySQL 8 / cPanel strict ONLY_FULL_GROUP_BY does not block legacy/aggregate reporting queries
                try {
                    $pdo->exec("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");
                } catch (Throwable) {
                }
                self::$pdo = $pdo;
                return self::$pdo;
            } catch (PDOException $e) {
                $lastErr = $e;
            }
        }

        $safeMsg = '[WoodlandBlade DB Error] ' . ($lastErr ? $lastErr->getMessage() : 'Unknown error') . ' (host=' . $cfg['host'] . ', db=' . $cfg['database'] . ', user=' . $cfg['username'] . ')';
        error_log($safeMsg);
        $logDir = base_path('storage/logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'app.log', '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $safeMsg . PHP_EOL, FILE_APPEND);
        throw new PDOException('Database connection failed. Please verify database configuration.', (int) ($lastErr ? $lastErr->getCode() : 0));
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        try {
            $stmt = self::connection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (\PDOException $e) {
            $msg = $e->getMessage();
            $code = (string) $e->getCode();
            $isMissingSchema = $code === '42S02' || $code === '42S22'
                || str_contains($msg, 'Base table or view not found')
                || str_contains($msg, 'Unknown column');

            if ($isMissingSchema && \App\Services\DatabaseBootstrap::ensureSchemaReady()) {
                $stmt = self::connection()->prepare($sql);
                $stmt->execute($params);
                return $stmt;
            }
            throw $e;
        }
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchColumn(string $sql, array $params = [], int $col = 0): mixed
    {
        return self::query($sql, $params)->fetchColumn($col);
    }

    public static function insert(string $sql, array $params = []): string
    {
        self::query($sql, $params);
        return self::connection()->lastInsertId();
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $started = !$pdo->inTransaction();
        if ($started) {
            $pdo->beginTransaction();
        }
        try {
            $result = $callback($pdo);
            if ($started && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function resetConnection(): void
    {
        self::$pdo = null;
    }
}

