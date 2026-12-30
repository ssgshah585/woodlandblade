-- ==============================================================================
-- Migration 004: Custom Made Bespoke Commissions & Quotation-to-Order Workflow
-- Compatible with MySQL 8.0+ and MariaDB 10.6+
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS custom_order_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(40) NOT NULL UNIQUE,
    access_token CHAR(48) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(140) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    shipping_country CHAR(2) NOT NULL,
    shipping_country_name VARCHAR(100) NOT NULL,
    shipping_state VARCHAR(100) NULL,
    shipping_city VARCHAR(100) NOT NULL,
    shipping_postal_code VARCHAR(30) NULL,
    shipping_address VARCHAR(255) NOT NULL,
    blade_category VARCHAR(100) NOT NULL,
    title VARCHAR(180) NOT NULL,
    desired_steel VARCHAR(120) NULL,
    desired_handle VARCHAR(120) NULL,
    blade_length VARCHAR(60) NULL,
    overall_length VARCHAR(60) NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    customer_budget_note VARCHAR(120) NULL,
    design_notes TEXT NOT NULL,
    reference_image_path VARCHAR(255) NOT NULL,
    extra_images_json TEXT NULL,
    status ENUM('pending_review', 'quoted', 'accepted', 'declined', 'cancelled') NOT NULL DEFAULT 'pending_review',
    quoted_unit_price DECIMAL(12,2) NULL,
    quoted_cost_estimate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    quoted_shipping_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    quoted_tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    quoted_total DECIMAL(12,2) NULL,
    quoted_currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    quoted_lead_time VARCHAR(120) NULL,
    quoted_payment_mode ENUM('full_advance', 'partial_deposit') NOT NULL DEFAULT 'full_advance',
    quoted_advance_amount DECIMAL(12,2) NULL,
    quote_valid_until DATE NULL,
    admin_quote_notes TEXT NULL,
    quoted_by_admin_id INT UNSIGNED NULL,
    quoted_at DATETIME NULL,
    customer_decision_notes TEXT NULL,
    accepted_at DATETIME NULL,
    declined_at DATETIME NULL,
    order_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cor_status (status, created_at),
    INDEX idx_cor_customer (customer_id),
    INDEX idx_cor_email (email),
    CONSTRAINT fk_cor_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_cor_admin FOREIGN KEY (quoted_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_cor_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

