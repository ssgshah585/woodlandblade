-- ============================================================================
-- WOODLAND BLADE — MIGRATION 006: Personalization & Customer Complaints Facility
-- Compatible with MySQL 8.0+ and MariaDB 10.4+
-- ============================================================================

-- 1. Cart Items Personalization Columns
ALTER TABLE cart_items
    ADD COLUMN is_personalized TINYINT(1) NOT NULL DEFAULT 0 AFTER unit_price_snapshot,
    ADD COLUMN personalization_type ENUM('none', 'text', 'logo', 'both') NOT NULL DEFAULT 'none' AFTER is_personalized,
    ADD COLUMN personalization_text VARCHAR(255) NULL AFTER personalization_type,
    ADD COLUMN personalization_logo VARCHAR(255) NULL AFTER personalization_text,
    ADD COLUMN personalization_font VARCHAR(50) NULL AFTER personalization_logo,
    ADD COLUMN personalization_position VARCHAR(50) NULL AFTER personalization_font,
    ADD COLUMN personalization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER personalization_position;

-- 2. Order Items Personalization Snapshot Columns
ALTER TABLE order_items
    ADD COLUMN is_personalized TINYINT(1) NOT NULL DEFAULT 0 AFTER weight_grams_snapshot,
    ADD COLUMN personalization_type ENUM('none', 'text', 'logo', 'both') NOT NULL DEFAULT 'none' AFTER is_personalized,
    ADD COLUMN personalization_text VARCHAR(255) NULL AFTER personalization_type,
    ADD COLUMN personalization_logo VARCHAR(255) NULL AFTER personalization_text,
    ADD COLUMN personalization_font VARCHAR(50) NULL AFTER personalization_logo,
    ADD COLUMN personalization_position VARCHAR(50) NULL AFTER personalization_font,
    ADD COLUMN personalization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER personalization_position;

-- 3. Contact Inquiries Complaint Facility & Customer Linking Columns
ALTER TABLE contact_inquiries
    MODIFY COLUMN inquiry_type ENUM('contact', 'product', 'wholesale', 'custom_order', 'complaint') NOT NULL DEFAULT 'contact',
    ADD COLUMN customer_id INT UNSIGNED NULL AFTER product_id,
    ADD COLUMN order_id INT UNSIGNED NULL AFTER customer_id,
    ADD COLUMN complaint_ref VARCHAR(40) NULL AFTER order_id,
    ADD INDEX idx_inq_complaint (complaint_ref);
