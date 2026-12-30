-- ==============================================================================
-- WOODLAND BLADE — Complete Normalized MySQL / MariaDB Database Schema
-- Compatible with MySQL 8.0+ and MariaDB 10.6+ (XAMPP & cPanel phpMyAdmin safe)
-- Note: Select your target database in phpMyAdmin before importing.
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. AUTHENTICATION, ROLES, CUSTOMERS & AUDIT LOGS
-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS admin_roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(60) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_key VARCHAR(100) NOT NULL UNIQUE,
    module VARCHAR(50) NOT NULL,
    label VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_role_permissions (
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_arp_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_arp_perm FOREIGN KEY (permission_id) REFERENCES admin_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_admins_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scope ENUM('admin', 'customer') NOT NULL,
    identifier VARCHAR(160) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_scope_ip_time (scope, ip_address, attempted_at),
    INDEX idx_login_scope_ident_time (scope, identifier, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id VARCHAR(64) NULL,
    old_values_json LONGTEXT NULL,
    new_values_json LONGTEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_admin_time (admin_id, created_at),
    INDEX idx_audit_entity (entity_type, entity_id),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(40) NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_customers_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    label VARCHAR(60) NOT NULL DEFAULT 'Primary',
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    country_code CHAR(2) NOT NULL DEFAULT 'US',
    country_name VARCHAR(100) NOT NULL,
    state_province VARCHAR(100) NULL,
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(30) NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255) NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cust_addr_customer (customer_id),
    CONSTRAINT fk_cust_addr_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    email VARCHAR(160) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_prt_token (token_hash),
    INDEX idx_prt_email (user_type, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. CATALOG, INVENTORY, REVIEWS & URL REDIRECTS
-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    description TEXT NULL,
    thumbnail_path VARCHAR(255) NULL,
    banner_path VARCHAR(255) NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    seo_title VARCHAR(180) NULL,
    seo_description VARCHAR(320) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cat_parent (parent_id),
    INDEX idx_cat_active_order (is_active, is_archived, display_order),
    CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    subcategory_id INT UNSIGNED NULL,
    name VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    sku VARCHAR(64) NOT NULL UNIQUE,
    product_type VARCHAR(80) NOT NULL DEFAULT 'Damascus Blade',
    short_description VARCHAR(500) NULL,
    description LONGTEXT NULL,
    selling_price DECIMAL(12,2) NOT NULL,
    cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    sale_price DECIMAL(12,2) NULL,
    wholesale_price DECIMAL(12,2) NULL,
    sale_starts_at DATETIME NULL,
    sale_ends_at DATETIME NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    stock_quantity INT NOT NULL DEFAULT 0,
    reserved_quantity INT NOT NULL DEFAULT 0,
    low_stock_threshold INT NOT NULL DEFAULT 5,
    blade_material VARCHAR(120) NULL,
    blade_length VARCHAR(60) NULL,
    overall_length VARCHAR(60) NULL,
    blade_thickness VARCHAR(60) NULL,
    handle_material VARCHAR(120) NULL,
    weight_grams INT UNSIGNED NOT NULL DEFAULT 400,
    sheath_info VARCHAR(180) NULL,
    finish_info VARCHAR(160) NULL,
    care_instructions TEXT NULL,
    faq_json LONGTEXT NULL,
    video_url VARCHAR(255) NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    featured_order INT NOT NULL DEFAULT 0,
    is_best_seller TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    age_restricted TINYINT(1) NOT NULL DEFAULT 1,
    restricted_countries_json TEXT NULL,
    tags VARCHAR(255) NULL,
    seo_title VARCHAR(180) NULL,
    seo_description VARCHAR(320) NULL,
    view_count INT UNSIGNED NOT NULL DEFAULT 0,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_prod_cat (category_id),
    INDEX idx_prod_subcat (subcategory_id),
    INDEX idx_prod_active_feat (is_active, is_archived, is_featured),
    INDEX idx_prod_price (selling_price),
    INDEX idx_prod_blade_handle (blade_material, handle_material),
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_prod_subcat FOREIGN KEY (subcategory_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    thumbnail_path VARCHAR(255) NULL,
    alt_text VARCHAR(200) NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pimg_product (product_id, display_order),
    CONSTRAINT fk_pimg_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_variants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    variant_name VARCHAR(120) NOT NULL,
    sku VARCHAR(80) NOT NULL UNIQUE,
    price_adjustment DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cost_adjustment DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stock_quantity INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pvar_product (product_id),
    CONSTRAINT fk_pvar_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_attributes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    attr_name VARCHAR(80) NOT NULL,
    attr_value VARCHAR(180) NOT NULL,
    display_order INT NOT NULL DEFAULT 0,
    INDEX idx_pattr_product (product_id),
    CONSTRAINT fk_pattr_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wishlists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_wishlist_cust_prod (customer_id, product_id),
    CONSTRAINT fk_wish_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_wish_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS url_redirects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    old_path VARCHAR(255) NOT NULL UNIQUE,
    new_path VARCHAR(255) NOT NULL,
    status_code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
    hit_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. BANKING, SHIPPING, CARTS, ORDERS, PAYMENTS & INVENTORY MOVEMENTS
-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(140) NOT NULL,
    account_holder_name VARCHAR(140) NOT NULL,
    account_number VARCHAR(80) NOT NULL,
    iban VARCHAR(64) NULL,
    swift_bic VARCHAR(32) NULL,
    branch_name VARCHAR(140) NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    instructions TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    display_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipping_zones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    countries_json TEXT NOT NULL,
    excluded_countries_json TEXT NULL,
    is_excluded_zone TINYINT(1) NOT NULL DEFAULT 0,
    base_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    per_kg_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    free_shipping_threshold DECIMAL(12,2) NULL,
    estimated_days VARCHAR(60) NULL,
    carrier_name VARCHAR(100) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipping_rates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    min_weight_grams INT UNSIGNED NOT NULL DEFAULT 0,
    max_weight_grams INT UNSIGNED NULL,
    min_order_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    rate_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    carrier_name VARCHAR(100) NULL,
    estimated_days VARCHAR(60) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_srate_zone FOREIGN KEY (zone_id) REFERENCES shipping_zones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
    discount_value DECIMAL(12,2) NOT NULL,
    min_order_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    max_discount_amount DECIMAL(12,2) NULL,
    applies_to ENUM('all', 'categories', 'products') NOT NULL DEFAULT 'all',
    target_ids_json TEXT NULL,
    usage_limit INT UNSIGNED NULL,
    usage_count INT UNSIGNED NOT NULL DEFAULT 0,
    allow_stacking TINYINT(1) NOT NULL DEFAULT 0,
    starts_at DATETIME NULL,
    expires_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128) NOT NULL,
    customer_id INT UNSIGNED NULL,
    coupon_code VARCHAR(60) NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cart_session (session_id),
    INDEX idx_cart_customer (customer_id),
    CONSTRAINT fk_cart_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price_snapshot DECIMAL(12,2) NOT NULL,
    is_personalized TINYINT(1) NOT NULL DEFAULT 0,
    personalization_type ENUM('none', 'text', 'logo', 'both') NOT NULL DEFAULT 'none',
    personalization_text VARCHAR(255) NULL,
    personalization_logo VARCHAR(255) NULL,
    personalization_font VARCHAR(50) NULL,
    personalization_position VARCHAR(50) NULL,
    personalization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_citem_cart (cart_id),
    CONSTRAINT fk_citem_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    CONSTRAINT fk_citem_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_citem_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(40) NOT NULL UNIQUE,
    tracking_token CHAR(48) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NULL,
    guest_email VARCHAR(160) NOT NULL,
    customer_name VARCHAR(140) NOT NULL,
    customer_phone VARCHAR(40) NOT NULL,
    shipping_country CHAR(2) NOT NULL,
    shipping_country_name VARCHAR(100) NOT NULL,
    shipping_state VARCHAR(100) NULL,
    shipping_city VARCHAR(100) NOT NULL,
    shipping_postal_code VARCHAR(30) NULL,
    shipping_address VARCHAR(255) NOT NULL,
    order_notes TEXT NULL,
    age_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    exchange_rate_to_base DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    shipping_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    shipping_cost_actual DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    grand_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_mode ENUM('full_advance', 'partial_deposit') NOT NULL DEFAULT 'full_advance',
    required_advance_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance_due DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_status ENUM(
        'awaiting_payment',
        'payment_proof_submitted',
        'verification_pending',
        'partially_paid',
        'payment_verified',
        'payment_rejected',
        'fully_paid',
        'refunded'
    ) NOT NULL DEFAULT 'awaiting_payment',
    order_status ENUM(
        'new',
        'awaiting_payment',
        'payment_under_review',
        'payment_confirmed',
        'processing',
        'packed',
        'shipped',
        'delivered',
        'cancelled',
        'refunded'
    ) NOT NULL DEFAULT 'awaiting_payment',
    coupon_id INT UNSIGNED NULL,
    coupon_code VARCHAR(60) NULL,
    stock_reserved TINYINT(1) NOT NULL DEFAULT 1,
    stock_reserved_until DATETIME NULL,
    admin_notes TEXT NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    placed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_customer (customer_id),
    INDEX idx_orders_pay_status (payment_status, placed_at),
    INDEX idx_orders_status (order_status, placed_at),
    INDEX idx_orders_paid_at (paid_at),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    variant_id INT UNSIGNED NULL,
    product_name_snapshot VARCHAR(180) NOT NULL,
    variant_name_snapshot VARCHAR(120) NULL,
    sku_snapshot VARCHAR(80) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price_snapshot DECIMAL(12,2) NOT NULL,
    unit_cost_snapshot DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    line_total DECIMAL(12,2) NOT NULL,
    line_cost_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    weight_grams_snapshot INT UNSIGNED NOT NULL DEFAULT 400,
    is_personalized TINYINT(1) NOT NULL DEFAULT 0,
    personalization_type ENUM('none', 'text', 'logo', 'both') NOT NULL DEFAULT 'none',
    personalization_text VARCHAR(255) NULL,
    personalization_logo VARCHAR(255) NULL,
    personalization_font VARCHAR(50) NULL,
    personalization_position VARCHAR(50) NULL,
    personalization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    INDEX idx_oitem_order (order_id),
    INDEX idx_oitem_product (product_id),
    CONSTRAINT fk_oitem_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oitem_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    CONSTRAINT fk_oitem_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    status_type ENUM('order', 'payment') NOT NULL DEFAULT 'order',
    old_status VARCHAR(50) NULL,
    new_status VARCHAR(50) NOT NULL,
    note VARCHAR(500) NULL,
    changed_by_admin_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_osh_order (order_id),
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_osh_admin FOREIGN KEY (changed_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    bank_account_id INT UNSIGNED NULL,
    payment_method ENUM('bank_transfer', 'direct_deposit') NOT NULL DEFAULT 'bank_transfer',
    amount_payable DECIMAL(12,2) NOT NULL,
    amount_received DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    transaction_reference VARCHAR(120) NULL,
    payment_date DATE NULL,
    sender_name VARCHAR(140) NULL,
    notes TEXT NULL,
    verification_status ENUM(
        'awaiting_payment',
        'proof_submitted',
        'verification_pending',
        'partially_paid',
        'verified',
        'rejected',
        'refunded'
    ) NOT NULL DEFAULT 'awaiting_payment',
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pay_order (order_id),
    INDEX idx_pay_status (verification_status),
    CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_bank FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id) ON DELETE SET NULL,
    CONSTRAINT fk_pay_admin FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_proofs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_filename VARCHAR(200) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    uploaded_by_ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pproof_payment (payment_id),
    INDEX idx_pproof_order (order_id),
    CONSTRAINT fk_pproof_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_pproof_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refunds (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    payment_id BIGINT UNSIGNED NULL,
    refund_amount DECIMAL(12,2) NOT NULL,
    reason VARCHAR(500) NOT NULL,
    refund_method VARCHAR(80) NOT NULL DEFAULT 'Bank Transfer Reversal',
    reference_code VARCHAR(120) NULL,
    restock_items TINYINT(1) NOT NULL DEFAULT 1,
    processed_by INT UNSIGNED NULL,
    refunded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_refund_order (order_id),
    INDEX idx_refund_date (refunded_at),
    CONSTRAINT fk_refund_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_refund_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    CONSTRAINT fk_refund_admin FOREIGN KEY (processed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    carrier VARCHAR(100) NOT NULL,
    tracking_number VARCHAR(120) NULL,
    tracking_url VARCHAR(255) NULL,
    shipping_cost_actual DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    shipped_at DATETIME NULL,
    delivered_at DATETIME NULL,
    delivery_status ENUM('pending', 'in_transit', 'out_for_delivery', 'delivered', 'exception') NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ship_order (order_id),
    CONSTRAINT fk_ship_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_ship_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NULL,
    order_id BIGINT UNSIGNED NULL,
    admin_id INT UNSIGNED NULL,
    movement_type ENUM('initial', 'sale_reserve', 'sale_commit', 'release', 'restock', 'adjustment', 'return') NOT NULL,
    quantity_delta INT NOT NULL,
    stock_before INT NOT NULL,
    stock_after INT NOT NULL,
    notes VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_inv_prod_time (product_id, created_at),
    CONSTRAINT fk_inv_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_inv_var FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
    CONSTRAINT fk_inv_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_inv_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED NULL,
    order_id BIGINT UNSIGNED NULL,
    reviewer_name VARCHAR(120) NOT NULL,
    reviewer_email VARCHAR(160) NULL,
    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(180) NULL,
    body TEXT NOT NULL,
    photo_path VARCHAR(255) NULL,
    is_verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('pending', 'approved', 'hidden') NOT NULL DEFAULT 'pending',
    moderated_by INT UNSIGNED NULL,
    moderated_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rev_prod_status (product_id, status),
    CONSTRAINT fk_rev_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_rev_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_rev_mod FOREIGN KEY (moderated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupon_redemptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED NULL,
    discount_applied DECIMAL(12,2) NOT NULL,
    redeemed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cred_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    CONSTRAINT fk_cred_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_cred_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. MARKETING TRACKING LINKS, ATTRIBUTION, BANNERS & NEWSLETTER
-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS marketing_campaigns (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(140) NOT NULL,
    platform VARCHAR(60) NOT NULL DEFAULT 'Instagram',
    description TEXT NULL,
    budget_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tracking_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED NULL,
    name VARCHAR(140) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    platform VARCHAR(60) NOT NULL DEFAULT 'Instagram',
    destination_type ENUM('home', 'shop', 'product', 'category', 'custom') NOT NULL DEFAULT 'home',
    destination_id INT UNSIGNED NULL,
    destination_url VARCHAR(255) NULL,
    coupon_id INT UNSIGNED NULL,
    expires_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tlink_campaign (campaign_id),
    CONSTRAINT fk_tlink_campaign FOREIGN KEY (campaign_id) REFERENCES marketing_campaigns(id) ON DELETE SET NULL,
    CONSTRAINT fk_tlink_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tracking_visits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tracking_link_id INT UNSIGNED NOT NULL,
    visitor_hash CHAR(64) NOT NULL,
    session_id VARCHAR(128) NULL,
    referrer VARCHAR(255) NULL,
    user_agent_hash CHAR(64) NULL,
    is_bot TINYINT(1) NOT NULL DEFAULT 0,
    landed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tvisit_link_time (tracking_link_id, landed_at),
    INDEX idx_tvisit_visitor (tracking_link_id, visitor_hash),
    CONSTRAINT fk_tvisit_link FOREIGN KEY (tracking_link_id) REFERENCES tracking_links(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_attributions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL UNIQUE,
    tracking_link_id INT UNSIGNED NULL,
    campaign_id INT UNSIGNED NULL,
    platform VARCHAR(60) NOT NULL,
    link_slug_snapshot VARCHAR(120) NOT NULL,
    campaign_name_snapshot VARCHAR(140) NOT NULL,
    attribution_model VARCHAR(60) NOT NULL DEFAULT 'last_eligible_click_30d',
    click_timestamp DATETIME NOT NULL,
    attributed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_oattr_link (tracking_link_id),
    INDEX idx_oattr_campaign (campaign_id),
    CONSTRAINT fk_oattr_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oattr_link FOREIGN KEY (tracking_link_id) REFERENCES tracking_links(id) ON DELETE SET NULL,
    CONSTRAINT fk_oattr_campaign FOREIGN KEY (campaign_id) REFERENCES marketing_campaigns(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcement_banners (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    messages_json LONGTEXT NOT NULL,
    separator_symbol VARCHAR(16) NOT NULL DEFAULT '•',
    text_color VARCHAR(20) NOT NULL DEFAULT '#F2EDE4',
    bg_color VARCHAR(20) NOT NULL DEFAULT '#183A2C',
    font_size_px TINYINT UNSIGNED NOT NULL DEFAULT 12,
    font_weight VARCHAR(20) NOT NULL DEFAULT '600',
    scroll_speed_pps SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    scroll_direction ENUM('left', 'right') NOT NULL DEFAULT 'left',
    pause_on_hover TINYINT(1) NOT NULL DEFAULT 1,
    position ENUM('above_header', 'below_hero', 'both') NOT NULL DEFAULT 'below_hero',
    link_type ENUM('none', 'shop', 'product', 'category', 'custom') NOT NULL DEFAULT 'none',
    link_target VARCHAR(255) NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL UNIQUE,
    full_name VARCHAR(120) NULL,
    source VARCHAR(80) NOT NULL DEFAULT 'footer',
    consent_given TINYINT(1) NOT NULL DEFAULT 1,
    consent_ip VARCHAR(45) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    unsubscribed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. FINANCIAL REPORTING, EXPENSES & CURRENCIES
-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS expense_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    is_cogs_excluded TINYINT(1) NOT NULL DEFAULT 0,
    description VARCHAR(255) NULL,
    display_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_category_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    exchange_rate_to_base DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
    expense_date DATE NOT NULL,
    payment_method VARCHAR(80) NOT NULL DEFAULT 'Bank Transfer',
    vendor_name VARCHAR(120) NULL,
    description TEXT NULL,
    receipt_path VARCHAR(255) NULL,
    marketing_campaign_id INT UNSIGNED NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_exp_date (expense_date),
    INDEX idx_exp_cat (expense_category_id),
    CONSTRAINT fk_exp_cat FOREIGN KEY (expense_category_id) REFERENCES expense_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_exp_campaign FOREIGN KEY (marketing_campaign_id) REFERENCES marketing_campaigns(id) ON DELETE SET NULL,
    CONSTRAINT fk_exp_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financial_adjustments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    adjustment_type ENUM('other_income', 'bank_fee', 'tax_adjustment', 'write_off', 'other_cost') NOT NULL,
    title VARCHAR(180) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'USD',
    exchange_rate_to_base DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
    adjustment_date DATE NOT NULL,
    order_id BIGINT UNSIGNED NULL,
    notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fadj_date (adjustment_date),
    CONSTRAINT fk_fadj_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_fadj_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS currency_rates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    currency_code CHAR(3) NOT NULL UNIQUE,
    currency_name VARCHAR(80) NOT NULL,
    symbol VARCHAR(10) NOT NULL,
    exchange_rate_to_usd DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. WEBSITE CMS, MEDIA LIBRARY, INQUIRIES & EMAIL LOGS
-- ------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value LONGTEXT NULL,
    setting_group VARCHAR(60) NOT NULL DEFAULT 'general',
    value_type VARCHAR(30) NOT NULL DEFAULT 'string',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS homepage_sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(80) NOT NULL UNIQUE,
    title VARCHAR(200) NULL,
    subtitle VARCHAR(400) NULL,
    body_html LONGTEXT NULL,
    cta_text VARCHAR(80) NULL,
    cta_url VARCHAR(255) NULL,
    secondary_cta_text VARCHAR(80) NULL,
    secondary_cta_url VARCHAR(255) NULL,
    image_path VARCHAR(255) NULL,
    extra_json LONGTEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_pages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title VARCHAR(180) NOT NULL,
    subtitle VARCHAR(300) NULL,
    body_html LONGTEXT NOT NULL,
    seo_title VARCHAR(180) NULL,
    seo_description VARCHAR(320) NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_library (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_path VARCHAR(255) NOT NULL,
    thumbnail_path VARCHAR(255) NULL,
    original_name VARCHAR(200) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    width INT UNSIGNED NULL,
    height INT UNSIGNED NULL,
    alt_text VARCHAR(200) NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_media_admin FOREIGN KEY (uploaded_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_inquiries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    inquiry_type ENUM('contact', 'product', 'wholesale', 'custom_order', 'complaint') NOT NULL DEFAULT 'contact',
    product_id INT UNSIGNED NULL,
    customer_id INT UNSIGNED NULL,
    order_id INT UNSIGNED NULL,
    complaint_ref VARCHAR(40) NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(40) NULL,
    company VARCHAR(140) NULL,
    country VARCHAR(100) NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'in_progress', 'replied', 'closed') NOT NULL DEFAULT 'new',
    admin_reply_notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_inq_status (status, created_at),
    INDEX idx_inq_complaint (complaint_ref),
    CONSTRAINT fk_inq_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recipient_email VARCHAR(160) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    template_name VARCHAR(80) NOT NULL,
    status ENUM('queued', 'sent', 'failed', 'skipped_unconfigured') NOT NULL DEFAULT 'queued',
    error_message TEXT NULL,
    related_entity VARCHAR(60) NULL,
    related_id VARCHAR(64) NULL,
    sent_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_elog_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- ------------------------------------------------------------------------------
-- 7. BASELINE SYSTEM LOOKUPS (Roles, Permissions, Expense Categories, Currencies)
-- ------------------------------------------------------------------------------

INSERT IGNORE INTO admin_roles (id, name, slug, description, is_system) VALUES
(1, 'Super Administrator', 'super_admin', 'Unrestricted executive access to storefront, finance, banking & admin security.', 1),
(2, 'Operations Manager', 'operations_manager', 'Manages orders, payment proof review, inventory, shipping & customers.', 1),
(3, 'Finance Analyst', 'finance_analyst', 'Manages Profit & Loss, expenses, refunds & financial exports.', 1),
(4, 'Catalog & Content Editor', 'catalog_editor', 'Manages products, categories, reviews, CMS pages & media.', 1),
(5, 'Marketing Specialist', 'marketing_lead', 'Manages tracking links, coupons, announcement banners & newsletter.', 1);

INSERT IGNORE INTO admin_permissions (permission_key, module, label, description) VALUES
('overview.dashboard', 'overview', 'Dashboard Overview', 'View executive dashboard KPIs'),
('overview.analytics', 'overview', 'Analytics Reports', 'View traffic and sales analytics'),
('catalog.view', 'catalog', 'View Catalog', 'Browse admin product & category lists'),
('catalog.manage', 'catalog', 'Manage Catalog', 'Create/edit/archive products and categories'),
('catalog.inventory', 'catalog', 'Inventory Control', 'Adjust stock levels and movement history'),
('catalog.reviews', 'catalog', 'Moderate Reviews', 'Approve or hide customer reviews'),
('sales.orders.view', 'sales', 'View Orders', 'View orders and customer invoices'),
('sales.orders.manage', 'sales', 'Manage Fulfillment', 'Update order statuses & shipments'),
('sales.payments.verify', 'sales', 'Verify Payments', 'Approve or reject manual bank transfers'),
('sales.refunds', 'sales', 'Process Refunds', 'Record refunds and cancellations'),
('sales.customers', 'sales', 'Manage Customers', 'View customer accounts and addresses'),
('finance.view', 'finance', 'View P&L & Reports', 'Access Profit & Loss and product profitability'),
('finance.expenses', 'finance', 'Manage Expenses', 'Record operating expenses and adjustments'),
('finance.export', 'finance', 'Export Financials', 'Download PDF & CSV financial statements'),
('marketing.links', 'marketing', 'Tracking Links', 'Create and monitor campaign sales links'),
('marketing.coupons', 'marketing', 'Discount Coupons', 'Create and edit promotional coupons'),
('marketing.banners', 'marketing', 'Sale Banners', 'Configure animated storefront announcement banners'),
('marketing.newsletter', 'marketing', 'Newsletter', 'Manage and export subscriber list'),
('website.cms', 'website', 'Website CMS & SEO', 'Edit homepage sections, legal pages & SEO'),
('website.media', 'website', 'Media Library', 'Upload and organize visual assets'),
('website.inquiries', 'website', 'Inquiries Inbox', 'Read and manage contact & wholesale inquiries'),
('settings.banking', 'settings', 'Bank & Advance Payment', 'Configure bank accounts and deposit rules'),
('settings.shipping', 'settings', 'Shipping Settings', 'Configure zones, rates & country exclusions'),
('settings.currency', 'settings', 'Currency & Tax', 'Configure currencies, exchange rates & tax'),
('settings.users', 'settings', 'Admin Users & Roles', 'Manage staff accounts and role permissions'),
('settings.general', 'settings', 'General & Security Settings', 'Configure store settings, SMTP & maintenance mode');

-- Grant all permissions to super_admin
INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 1, id FROM admin_permissions;

-- Operations Manager permissions
INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 2, id FROM admin_permissions WHERE permission_key IN (
    'overview.dashboard', 'catalog.view', 'catalog.inventory', 'catalog.reviews',
    'sales.orders.view', 'sales.orders.manage', 'sales.payments.verify', 'sales.customers', 'website.inquiries'
);

-- Finance Analyst permissions
INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 3, id FROM admin_permissions WHERE permission_key IN (
    'overview.dashboard', 'overview.analytics', 'sales.orders.view', 'sales.payments.verify',
    'sales.refunds', 'finance.view', 'finance.expenses', 'finance.export'
);

-- Catalog Editor permissions
INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 4, id FROM admin_permissions WHERE permission_key IN (
    'overview.dashboard', 'catalog.view', 'catalog.manage', 'catalog.inventory', 'catalog.reviews',
    'website.cms', 'website.media'
);

-- Marketing Specialist permissions
INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 5, id FROM admin_permissions WHERE permission_key IN (
    'overview.dashboard', 'overview.analytics', 'catalog.view',
    'marketing.links', 'marketing.coupons', 'marketing.banners', 'marketing.newsletter'
);

INSERT IGNORE INTO expense_categories (id, name, slug, is_cogs_excluded, description, display_order) VALUES
(1, 'Advertising & Paid Social', 'advertising', 0, 'Meta, Instagram, TikTok, Google, and creator sponsorship spend.', 1),
(2, 'Outbound Shipping & Freight', 'shipping', 0, 'Courier charges borne by the business (distinct from itemized shipment costs).', 2),
(3, 'Luxury Packaging & Presentation', 'packaging', 0, 'Presentation walnut boxes, oiled wax wraps, certificates, and mailers.', 3),
(4, 'Product Manufacturing & Inventory Acquisition', 'manufacturing', 1, 'Workshop forging & raw billet stock purchases (excluded from P&L Operating Expenses to prevent double-counting with COGS).', 4),
(5, 'Website, Software & Tools', 'website', 0, 'Domain registrations, SSL, plugins, and analytics tools.', 5),
(6, 'Hosting & Infrastructure', 'hosting', 0, 'Web hosting, backups, and CDN bandwidth.', 6),
(7, 'Bank & Transaction Fees', 'transaction-fees', 0, 'Wire receipt fees, currency conversion charges, and banking fees.', 7),
(8, 'Workshop & Operations Salaries', 'salaries', 0, 'Staff payroll and artisan contractor stipends.', 8),
(9, 'Miscellaneous Operating Expense', 'miscellaneous', 0, 'Office supplies, photography props, and general overhead.', 9);

INSERT IGNORE INTO currency_rates (currency_code, currency_name, symbol, exchange_rate_to_usd, is_default, is_active) VALUES
('USD', 'US Dollar', '$', 1.000000, 1, 1),
('EUR', 'Euro', '€', 1.080000, 0, 1),
('GBP', 'British Pound', '£', 1.270000, 0, 1),
('CAD', 'Canadian Dollar', 'CA$', 0.720000, 0, 1),
('AUD', 'Australian Dollar', 'A$', 0.650000, 0, 1);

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

CREATE TABLE IF NOT EXISTS support_conversations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_uuid CHAR(36) NOT NULL UNIQUE,
    visitor_token_hash CHAR(64) NOT NULL,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(120) NULL,
    customer_email VARCHAR(180) NULL,
    customer_phone VARCHAR(60) NULL,
    language ENUM('en', 'ur') NOT NULL DEFAULT 'en',
    mode ENUM('ai', 'human_pending', 'human_active', 'offline_message') NOT NULL DEFAULT 'ai',
    ai_paused TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('open', 'pending_human', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    assigned_admin_id INT UNSIGNED NULL,
    ai_resolved TINYINT(1) NOT NULL DEFAULT 0,
    escalated_reason VARCHAR(255) NULL,
    subject VARCHAR(200) NULL,
    page_url VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    customer_typing_at DATETIME NULL,
    admin_typing_at DATETIME NULL,
    customer_last_seen_at DATETIME NULL,
    admin_last_seen_at DATETIME NULL,
    first_human_reply_at DATETIME NULL,
    rating_score TINYINT UNSIGNED NULL,
    rating_comment VARCHAR(500) NULL,
    resolved_at DATETIME NULL,
    last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sc_status_msg (status, last_message_at),
    INDEX idx_sc_mode_msg (mode, last_message_at),
    INDEX idx_sc_visitor (visitor_token_hash),
    INDEX idx_sc_customer (customer_id, last_message_at),
    INDEX idx_sc_email (customer_email),
    CONSTRAINT fk_sc_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_sc_admin FOREIGN KEY (assigned_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    sender_type ENUM('customer', 'ai', 'admin', 'system') NOT NULL,
    sender_admin_id INT UNSIGNED NULL,
    sender_name VARCHAR(120) NULL,
    message_type ENUM('text', 'product_card', 'image', 'handoff', 'quick_actions', 'system') NOT NULL DEFAULT 'text',
    body TEXT NOT NULL,
    metadata_json JSON NULL,
    is_read_by_customer TINYINT(1) NOT NULL DEFAULT 0,
    is_read_by_admin TINYINT(1) NOT NULL DEFAULT 0,
    read_by_customer_at DATETIME NULL,
    read_by_admin_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sm_conv_id (conversation_id, id),
    INDEX idx_sm_unread_admin (is_read_by_admin, sender_type),
    INDEX idx_sm_unread_cust (is_read_by_customer, sender_type),
    CONSTRAINT fk_sm_conv FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_sm_admin FOREIGN KEY (sender_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_internal_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NULL,
    note_body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sin_conv (conversation_id, id),
    CONSTRAINT fk_sin_conv FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_sin_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_faqs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_en VARCHAR(255) NOT NULL,
    question_ur VARCHAR(255) NULL,
    keywords VARCHAR(255) NULL,
    answer_en TEXT NOT NULL,
    answer_ur TEXT NULL,
    category VARCHAR(60) NOT NULL DEFAULT 'General',
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sfaq_active (is_active, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_knowledge_docs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    topic VARCHAR(80) NOT NULL DEFAULT 'Policy',
    content MEDIUMTEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_by_admin_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_skd_active (is_active, topic),
    CONSTRAINT fk_skd_admin FOREIGN KEY (updated_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_quick_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    shortcut VARCHAR(40) NULL,
    body TEXT NOT NULL,
    category VARCHAR(60) NOT NULL DEFAULT 'Support',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sqr_active (is_active, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_rate_limits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rate_key CHAR(64) NOT NULL,
    action_type VARCHAR(30) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_srl_lookup (rate_key, action_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

