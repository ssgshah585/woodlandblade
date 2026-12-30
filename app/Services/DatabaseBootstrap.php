<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Automatic & Idempotent cPanel/XAMPP Database Schema & Migration Initializer.
 * Triggers only when PDO throws missing-table (42S02) or missing-column (42S22).
 */
class DatabaseBootstrap
{
    public static function ensureSchemaReady(): bool
    {
        $pdo = Database::connection();
        $tables = [];
        foreach ($pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM) as $row) {
            $tables[] = strtolower((string) $row[0]);
        }

        // Case A: Completely empty database (fresh cPanel DB created via MySQL Wizard)
        if (empty($tables)) {
            self::runSqlFile(base_path('database/schema.sql'));
            self::runSqlFile(base_path('database/seeds/seed_demo_data.sql'));
            self::runSqlFile(base_path('database/migrations/002_monogram_articles_platforms.sql'));
            self::runSqlFile(base_path('database/migrations/003_showcase_animations.sql'));
            self::ensureFeaturedOrderColumn($pdo);
            self::runSqlFile(base_path('database/migrations/004_custom_orders.sql'));
            self::runSqlFile(base_path('database/migrations/005_support_chat.sql'));
            self::ensurePersonalizationColumns($pdo);
            self::ensureComplaintColumns($pdo);
            return true;
        }

        $didMigrate = false;

        // Case B: Existing database missing newer feature migrations (002 / 003 / 004 / 005 / 006)
        if (!in_array('homepage_articles', $tables, true) || !in_array('social_platforms', $tables, true)) {
            self::runSqlFile(base_path('database/migrations/002_monogram_articles_platforms.sql'));
            $didMigrate = true;
        }

        if (!in_array('hero_showcase_items', $tables, true)) {
            self::runSqlFile(base_path('database/migrations/003_showcase_animations.sql'));
            $didMigrate = true;
        }

        if (in_array('products', $tables, true) && self::ensureFeaturedOrderColumn($pdo)) {
            $didMigrate = true;
        }

        if (!in_array('custom_order_requests', $tables, true)) {
            self::runSqlFile(base_path('database/migrations/004_custom_orders.sql'));
            $didMigrate = true;
        }

        if (!in_array('support_conversations', $tables, true)) {
            self::runSqlFile(base_path('database/migrations/005_support_chat.sql'));
            $didMigrate = true;
        }

        if (in_array('cart_items', $tables, true) && self::ensurePersonalizationColumns($pdo)) {
            $didMigrate = true;
        }

        if (in_array('contact_inquiries', $tables, true) && self::ensureComplaintColumns($pdo)) {
            $didMigrate = true;
        }

        return $didMigrate;
    }

    private static function ensurePersonalizationColumns(\PDO $pdo): bool
    {
        $didChange = false;
        try {
            // Check cart_items
            $cartCols = $pdo->query('SHOW COLUMNS FROM cart_items')->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array('is_personalized', $cartCols, true)) {
                $pdo->exec("ALTER TABLE cart_items
                    ADD COLUMN is_personalized TINYINT(1) NOT NULL DEFAULT 0 AFTER unit_price_snapshot,
                    ADD COLUMN personalization_type ENUM('none', 'text', 'logo', 'both') NOT NULL DEFAULT 'none' AFTER is_personalized,
                    ADD COLUMN personalization_text VARCHAR(255) NULL AFTER personalization_type,
                    ADD COLUMN personalization_logo VARCHAR(255) NULL AFTER personalization_text,
                    ADD COLUMN personalization_font VARCHAR(50) NULL AFTER personalization_logo,
                    ADD COLUMN personalization_position VARCHAR(50) NULL AFTER personalization_font,
                    ADD COLUMN personalization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER personalization_position");
                $didChange = true;
            }

            // Check order_items
            $orderCols = $pdo->query('SHOW COLUMNS FROM order_items')->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array('is_personalized', $orderCols, true)) {
                $pdo->exec("ALTER TABLE order_items
                    ADD COLUMN is_personalized TINYINT(1) NOT NULL DEFAULT 0 AFTER weight_grams_snapshot,
                    ADD COLUMN personalization_type ENUM('none', 'text', 'logo', 'both') NOT NULL DEFAULT 'none' AFTER is_personalized,
                    ADD COLUMN personalization_text VARCHAR(255) NULL AFTER personalization_type,
                    ADD COLUMN personalization_logo VARCHAR(255) NULL AFTER personalization_text,
                    ADD COLUMN personalization_font VARCHAR(50) NULL AFTER personalization_logo,
                    ADD COLUMN personalization_position VARCHAR(50) NULL AFTER personalization_font,
                    ADD COLUMN personalization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER personalization_position");
                $didChange = true;
            }
        } catch (\Throwable $e) {
            error_log('[WoodlandBlade Auto-Migration] ensurePersonalizationColumns: ' . $e->getMessage());
        }
        return $didChange;
    }

    private static function ensureComplaintColumns(\PDO $pdo): bool
    {
        $didChange = false;
        try {
            $inqCols = $pdo->query('SHOW COLUMNS FROM contact_inquiries')->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array('complaint_ref', $inqCols, true)) {
                $pdo->exec("ALTER TABLE contact_inquiries
                    MODIFY COLUMN inquiry_type ENUM('contact', 'product', 'wholesale', 'custom_order', 'complaint') NOT NULL DEFAULT 'contact',
                    ADD COLUMN customer_id INT UNSIGNED NULL AFTER product_id,
                    ADD COLUMN order_id INT UNSIGNED NULL AFTER customer_id,
                    ADD COLUMN complaint_ref VARCHAR(40) NULL AFTER order_id,
                    ADD INDEX idx_inq_complaint (complaint_ref)");
                $didChange = true;
            }
        } catch (\Throwable $e) {
            error_log('[WoodlandBlade Auto-Migration] ensureComplaintColumns: ' . $e->getMessage());
        }
        return $didChange;
    }

    private static function ensureFeaturedOrderColumn(\PDO $pdo): bool
    {
        $cols = $pdo->query('SHOW COLUMNS FROM products')->fetchAll(\PDO::FETCH_COLUMN);
        if (!in_array('featured_order', $cols, true)) {
            $pdo->exec('ALTER TABLE products ADD COLUMN featured_order INT NOT NULL DEFAULT 0 AFTER is_featured');
            return true;
        }
        return false;
    }

    public static function runSqlFile(string $absPath): void
    {
        if (!is_file($absPath) || !is_readable($absPath)) {
            return;
        }
        $sql = file_get_contents($absPath);
        if ($sql === false || trim($sql) === '') {
            return;
        }

        $pdo = Database::connection();
        $statements = self::splitSqlStatements($sql);
        foreach ($statements as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
    }

    /**
     * Quote- and comment-aware SQL statement splitter safe for HTML/JSON strings containing semicolons.
     */
    public static function splitSqlStatements(string $sql): array
    {
        // Strip UTF-8 BOM if present
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $len = strlen($sql);
        $statements = [];
        $buf = '';

        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }
                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-' && (($i + 2 < $len && ($sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\r" || $sql[$i + 2] === "\n")) || $i + 2 === $len)) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($inSingle) {
                if ($ch === '\\' && $next !== '') {
                    $buf .= $ch . $next;
                    $i++;
                    continue;
                }
                if ($ch === "'" && $next === "'") {
                    $buf .= "''";
                    $i++;
                    continue;
                }
                if ($ch === "'") {
                    $inSingle = false;
                }
                $buf .= $ch;
                continue;
            }

            if ($inDouble) {
                if ($ch === '\\' && $next !== '') {
                    $buf .= $ch . $next;
                    $i++;
                    continue;
                }
                if ($ch === '"' && $next === '"') {
                    $buf .= '""';
                    $i++;
                    continue;
                }
                if ($ch === '"') {
                    $inDouble = false;
                }
                $buf .= $ch;
                continue;
            }

            if ($inBacktick) {
                if ($ch === '`') {
                    $inBacktick = false;
                }
                $buf .= $ch;
                continue;
            }

            if ($ch === "'") {
                $inSingle = true;
                $buf .= $ch;
                continue;
            }
            if ($ch === '"') {
                $inDouble = true;
                $buf .= $ch;
                continue;
            }
            if ($ch === '`') {
                $inBacktick = true;
                $buf .= $ch;
                continue;
            }

            if ($ch === ';') {
                $trimmed = trim($buf);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        $tail = trim($buf);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }
}

