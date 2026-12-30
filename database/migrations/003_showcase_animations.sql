-- ==============================================================================
-- Migration 003: Luxury 3D Mirror Showcase & Smart Animation Management Settings
-- Compatible with MySQL 8.0+ and MariaDB 10.6+
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS hero_showcase_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    custom_label VARCHAR(80) NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_hsi_product (product_id),
    INDEX idx_hsi_active_order (is_active, display_order),
    CONSTRAINT fk_hsi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO site_settings (setting_key, setting_value, setting_group, value_type) VALUES
('showcase_enabled', '1', 'animation', 'boolean'),
('showcase_style', 'orbital_mirror', 'animation', 'string'),
('showcase_speed_factor', '48', 'animation', 'number'),
('showcase_auto_rotate', '1', 'animation', 'boolean'),
('showcase_reflection', '1', 'animation', 'boolean'),
('showcase_float_motion', '1', 'animation', 'boolean'),
('showcase_rotation_3d', '1', 'animation', 'boolean'),
('anim_entrances_enabled', '1', 'animation', 'boolean'),
('anim_intensity', 'luxury', 'animation', 'string'),
('anim_parallax', '1', 'animation', 'boolean'),
('anim_card_tilt', '1', 'animation', 'boolean'),
('anim_magnetic_buttons', '1', 'animation', 'boolean'),
('anim_cursor_glow', '1', 'animation', 'boolean');

INSERT IGNORE INTO hero_showcase_items (product_id, custom_label, display_order, is_active)
SELECT p.id, v.lbl, v.ord, 1
FROM products p
JOIN (
    SELECT 3 AS pid, 'Damascus Sword' AS lbl, 1 AS ord
    UNION ALL SELECT 2, 'Damascus Dagger', 2
    UNION ALL SELECT 1, 'Hunting Knife', 3
    UNION ALL SELECT 4, 'Damascus Axe', 4
    UNION ALL SELECT 10, 'Pocket Knife', 5
    UNION ALL SELECT 9, 'Bowie Masterwork', 6
) v ON v.pid = p.id;

-- Featured order column on products (run once when migrating existing DB)
-- ALTER TABLE products ADD COLUMN featured_order INT NOT NULL DEFAULT 0 AFTER is_featured;
