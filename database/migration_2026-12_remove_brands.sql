-- Removes brands from an existing janetgreen database (a fresh import of
-- janetgreen.sql no longer has them). Run once. If you also need
-- migration_2026-12_new_products.sql, run this file first.

ALTER TABLE `products` DROP FOREIGN KEY `products_ibfk_2`;
ALTER TABLE `products` DROP INDEX `product_brand`, DROP COLUMN `product_brand`;
DROP TABLE IF EXISTS `brands`;
