-- ==============================================================================
-- WOODLAND BLADE — Migration 001 Rollback Script
-- WARNING: Permanently drops all Woodland Blade tables. Backup before running!
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS social_platforms;
DROP TABLE IF EXISTS homepage_articles;
DROP TABLE IF EXISTS email_logs;
DROP TABLE IF EXISTS contact_inquiries;
DROP TABLE IF EXISTS media_library;
DROP TABLE IF EXISTS content_pages;
DROP TABLE IF EXISTS homepage_sections;
DROP TABLE IF EXISTS site_settings;
DROP TABLE IF EXISTS currency_rates;
DROP TABLE IF EXISTS financial_adjustments;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS expense_categories;
DROP TABLE IF EXISTS newsletter_subscribers;
DROP TABLE IF EXISTS announcement_banners;
DROP TABLE IF EXISTS order_attributions;
DROP TABLE IF EXISTS tracking_visits;
DROP TABLE IF EXISTS tracking_links;
DROP TABLE IF EXISTS marketing_campaigns;
DROP TABLE IF EXISTS coupon_redemptions;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS inventory_movements;
DROP TABLE IF EXISTS shipments;
DROP TABLE IF EXISTS refunds;
DROP TABLE IF EXISTS payment_proofs;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS shipping_rates;
DROP TABLE IF EXISTS shipping_zones;
DROP TABLE IF EXISTS bank_accounts;
DROP TABLE IF EXISTS url_redirects;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS product_attributes;
DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS password_reset_tokens;
DROP TABLE IF EXISTS customer_addresses;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS admin_audit_logs;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS admin_role_permissions;
DROP TABLE IF EXISTS admin_permissions;
DROP TABLE IF EXISTS admin_roles;

SET FOREIGN_KEY_CHECKS = 1;

