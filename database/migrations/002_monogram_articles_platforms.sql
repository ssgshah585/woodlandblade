-- ==============================================================================
-- Migration 002: Brand Monogram, Running Homepage Articles & Enable/Disable Platforms
-- Compatible with MySQL 8.0+ and MariaDB 10.6+
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS homepage_articles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    category_label VARCHAR(80) NOT NULL DEFAULT 'Craftsmanship',
    excerpt VARCHAR(420) NOT NULL,
    body_html LONGTEXT NULL,
    image_path VARCHAR(255) NULL,
    link_url VARCHAR(255) NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ha_active_order (is_active, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS social_platforms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    platform_key VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL,
    platform_type ENUM('social', 'marketplace', 'messaging', 'other') NOT NULL DEFAULT 'social',
    url VARCHAR(255) NULL,
    badge_text VARCHAR(40) NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sp_enabled_order (is_enabled, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Brand Monogram, Articles Animation & Expanded SEO Settings
INSERT INTO site_settings (setting_key, setting_value, setting_group, value_type) VALUES
('monogram_mode', 'svg_crest', 'brand', 'string'),
('monogram_initials', 'WB', 'brand', 'string'),
('monogram_tagline', 'Damascus Steel Atelier', 'brand', 'string'),
('monogram_image', 'assets/images/brand/logo-mark.svg', 'brand', 'string'),
('articles_marquee_enabled', '1', 'articles', 'boolean'),
('articles_section_title', 'Forge Journal & Steel Chronicles', 'articles', 'string'),
('articles_section_subtitle', 'Field notes, pattern-welding metallurgy, and heritage blade care from the Woodland Blade bench.', 'articles', 'string'),
('articles_animation_speed_pps', '45', 'articles', 'number'),
('articles_animation_direction', 'left', 'articles', 'string'),
('articles_pause_on_hover', '1', 'articles', 'boolean'),
('seo_keywords', 'Damascus steel knives, handmade Damascus sword, Damascus dagger, bearded camp axe, luxury hunting knife, Woodland Blade', 'seo', 'string'),
('seo_robots_index', '1', 'seo', 'boolean'),
('seo_google_verification', '', 'seo', 'string')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Shift default announcement ticker to header position so running banner sits prominently in header
UPDATE announcement_banners SET position = 'above_header' WHERE id = 1;

-- Seed Editorial Running Articles
INSERT IGNORE INTO homepage_articles (id, title, slug, category_label, excerpt, body_html, image_path, link_url, display_order, is_active, is_demo) VALUES
(1, 'Inside 256-Layer Pattern Welding', 'inside-256-layer-pattern-welding', 'Metallurgy', 'How alternating billets of 1095 high-carbon steel and 15N20 nickel steel fuse at 1,100°C to reveal permanent organic wave grain.', '<p>True pattern-welded Damascus steel is never surface laser-etched. At Woodland Blade, alternating bars of 1095 carbon steel and 15N20 nickel-alloy steel are stacked, fluxed, forge-welded, drawn, cut, and re-stacked until exceeding 256 alternating layers.</p><p>After precision grinding and differential heat treatment, ferric chloride etching darkens the 1095 layers while leaving nickel-rich 15N20 ridges gleaming silver.</p>', 'assets/images/craft/craft-forge.jpg', '/about', 1, 1, 1),
(2, 'Why Stabilized Turkish Walnut Outlasts Ordinary Timber', 'stabilized-turkish-walnut-handles', 'Handle Craft', 'Vacuum-resin stabilization protects heirloom burl wood against backcountry moisture, sweat, and seasonal cracking.', '<p>Natural burl wood carries mesmerizing figure, yet untreated hardwood expands in wet forests and shrinks in arid climates. We vacuum-cure kiln-dried Turkish walnut and maple burl scales so every bolster seam remains flush across decades of field work.</p>', 'assets/images/products/hunting-knife.jpg', '/category/hunting-knives', 2, 1, 1),
(3, 'Balancing a Royal Damascus Arming Sword', 'balancing-royal-damascus-arming-sword', 'Swordsmithing', 'Distal taper and pommel mass transform a 36-inch steel blade into an agile, responsive extension of the wrist.', '<p>A decorative wall-hanger feels tip-heavy and sluggish. By forging progressive distal taper from guard to point and tuning a solid brass scent-stopper pommel, our arming swords center balance within inches of the crossguard.</p>', 'assets/images/products/sword.jpg', '/category/damascus-swords', 3, 1, 1),
(4, 'Protecting Carbon Damascus Steel From Coastal Humidity', 'protecting-carbon-damascus-steel', 'Blade Care', 'Three minutes with warm water, dry linen, and pure camellia oil preserves deep contrast etching for generations.', '<p>High-carbon steel rewards attentive care. Rinse acidic fruit or salt moisture immediately, dry thoroughly, apply two drops of food-safe camellia or mineral oil, and store fixed blades beside—rather than inside—leather sheaths during off-season months.</p>', 'assets/images/products/leather-sheath.jpg', '/category/handmade-accessories', 4, 1, 1),
(5, 'Choosing Between Drop-Point & Bowie Field Profiles', 'drop-point-vs-bowie-profiles', 'Field Guide', 'Comparing controlled tip geometry for precision skinning against clip-point chopping reach in deep timber.', '<p>A compact 4.75-inch drop-point hunter keeps the tip controlled during game dressing, whereas a 9.5-inch full-tang Bowie offers sweeping camp clearing power and unmistakable heritage presence.</p>', 'assets/images/products/bowie-knife.jpg', '/category/hunting-knives', 5, 1, 1),
(6, 'Bearded Axe Geometry for Trail & Timber Craft', 'bearded-axe-geometry', 'Axes & Timber', 'Why the swept lower beard lets your hand choke up beneath the bit for delicate carving and feather-sticking.', '<p>Unlike generic hardware hatchets, a traditional bearded Damascus bit lightens head swing weight while allowing safe finger placement directly behind the cutting edge for fine woodwork around camp.</p>', 'assets/images/products/axe.svg', '/category/damascus-axes', 6, 1, 1);

-- Seed Social & Marketplace Platforms (Social Media, Etsy Store, and Custom Platforms)
INSERT IGNORE INTO social_platforms (platform_key, name, platform_type, url, badge_text, display_order, is_enabled, is_system) VALUES
('instagram', 'Instagram', 'social', 'https://instagram.com/woodlandblade', 'IG', 1, 1, 1),
('facebook', 'Facebook', 'social', 'https://facebook.com/woodlandblade', 'FB', 2, 1, 1),
('etsy', 'Etsy Store', 'marketplace', 'https://www.etsy.com/shop/woodlandblade', 'Etsy', 3, 1, 1),
('tiktok', 'TikTok', 'social', 'https://tiktok.com/@woodlandblade', 'TT', 4, 1, 1),
('pinterest', 'Pinterest', 'social', 'https://pinterest.com/woodlandblade', 'Pin', 5, 1, 1),
('youtube', 'YouTube', 'social', 'https://youtube.com/@woodlandblade', 'YT', 6, 1, 1),
('amazon_handmade', 'Amazon Handmade', 'marketplace', '', 'AMZ', 7, 0, 0),
('ebay', 'eBay Store', 'marketplace', '', 'eBay', 8, 0, 0);

