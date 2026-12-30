<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Security;

class DatabaseBackupService
{
    public static function backupDir(): string
    {
        $dir = storage_path('backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
        $indexHtml = $dir . DIRECTORY_SEPARATOR . 'index.html';
        if (!is_file($indexHtml)) {
            @file_put_contents($indexHtml, '');
        }
        return $dir;
    }

    /**
     * Pure-PHP PDO SQL backup generator (works identically on XAMPP and cPanel shared hosting
     * without requiring shell exec or mysqldump binaries).
     *
     * @return array{filename: string, path: string, size_bytes: int, tables: int, rows: int, created_at: string}
     */
    public static function createBackup(string $prefix = 'pre_financial_reset'): array
    {
        $pdo = Database::connection();
        $dir = self::backupDir();
        if (!is_dir($dir) || !is_writable($dir)) {
            throw new \RuntimeException('Protected backup directory storage/backups is not writable. Backup aborted.');
        }

        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '_', $prefix) ?: 'backup';
        $filename = sprintf('%s_%s_%s.sql', $safePrefix, gmdate('Ymd_His'), substr(Security::randomToken(4), 0, 8));
        $absPath = $dir . DIRECTORY_SEPARATOR . $filename;

        $fp = @fopen($absPath, 'wb');
        if (!$fp) {
            throw new \RuntimeException("Unable to open backup file for writing: {$filename}");
        }

        $tableCount = 0;
        $rowCount = 0;
        try {
            $dbName = (string) ($pdo->query('SELECT DATABASE()')->fetchColumn() ?: 'woodland_blade');
            fwrite($fp, "-- Woodland Blade Database Snapshot ({$safePrefix})\n");
            fwrite($fp, '-- Generated UTC: ' . gmdate('Y-m-d H:i:s') . "\n");
            fwrite($fp, "-- Database: {$dbName}\n\n");
            fwrite($fp, "SET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $table = (string) $table;
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
                    continue;
                }
                $tableCount++;
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM);
                $createSql = $createRow[1] ?? '';
                if ($createSql !== '') {
                    fwrite($fp, "-- Table structure for `{$table}`\n");
                    fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($fp, $createSql . ";\n\n");
                }

                $stmt = $pdo->query("SELECT * FROM `{$table}`");
                $batch = [];
                $colsSql = '';
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $rowCount++;
                    if ($colsSql === '') {
                        $colsSql = implode(', ', array_map(static fn (string $c): string => "`{$c}`", array_keys($row)));
                    }
                    $vals = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($val) || is_float($val)) {
                            $vals[] = (string) $val;
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    $batch[] = '(' . implode(', ', $vals) . ')';
                    if (count($batch) >= 100) {
                        fwrite($fp, "INSERT INTO `{$table}` ({$colsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if (!empty($batch)) {
                    fwrite($fp, "INSERT INTO `{$table}` ({$colsSql}) VALUES\n" . implode(",\n", $batch) . ";\n\n");
                }
            }

            fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fflush($fp);
        } catch (\Throwable $e) {
            fclose($fp);
            @unlink($absPath);
            throw new \RuntimeException('Database backup failed before reset: ' . $e->getMessage(), 0, $e);
        }
        fclose($fp);

        clearstatcache(true, $absPath);
        $size = is_file($absPath) ? (int) filesize($absPath) : 0;
        if ($size < 100 || $tableCount === 0) {
            @unlink($absPath);
            throw new \RuntimeException('Database backup verification failed (empty output). Deletion aborted.');
        }

        return [
            'filename' => $filename,
            'path' => $absPath,
            'size_bytes' => $size,
            'tables' => $tableCount,
            'rows' => $rowCount,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<int, array{filename: string, size_bytes: int, modified_at: string}>
     */
    public static function listBackups(int $limit = 15): array
    {
        $dir = self::backupDir();
        $files = @glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        $out = [];
        foreach (array_slice($files, 0, $limit) as $f) {
            $out[] = [
                'filename' => basename($f),
                'size_bytes' => (int) filesize($f),
                'modified_at' => gmdate('Y-m-d H:i:s', (int) filemtime($f)),
            ];
        }
        return $out;
    }

    public static function findBackupPath(string $filename): ?string
    {
        if (!preg_match('/^[a-zA-Z0-9_.-]+\.sql$/', $filename)) {
            return null;
        }
        $abs = self::backupDir() . DIRECTORY_SEPARATOR . basename($filename);
        return is_file($abs) && is_readable($abs) ? $abs : null;
    }
}

