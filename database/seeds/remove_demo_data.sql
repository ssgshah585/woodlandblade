-- ==============================================================================
-- WOODLAND BLADE — Safe Pre-Launch Demo Data Removal Script
-- Removes ONLY records marked `is_demo = 1`, leaving real orders, categories,
-- admin roles, permissions, and CMS pages intact.
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM orders WHERE is_demo = 1;
DELETE FROM product_reviews WHERE is_demo = 1;
DELETE FROM products WHERE is_demo = 1;
DELETE FROM bank_accounts WHERE is_demo = 1;
DELETE FROM tracking_links WHERE is_demo = 1;
DELETE FROM expenses WHERE is_demo = 1;
DELETE FROM homepage_articles WHERE is_demo = 1;

SET FOREIGN_KEY_CHECKS = 1;

