-- AI Declaration (Database)
-- Your contribution: 70%
--     I handled the products, categories, prices and stock, and deciding what each table must hold.
--     Why I did this myself: the product data and business rules come from the owner's real stock.
-- AI contribution: 30% (Claude by Anthropic, through Claude Code)
--     AI drafted the SQL schema, migration and seed scripts from my instructions.
--     Why AI: to write the SQL statements and keys consistently.
--     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
--     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
--     the live site, and can explain how this file works. I take responsibility for it.

-- Removes brands from an existing janetgreen database (a fresh import of
-- janetgreen.sql no longer has them). Run once. If you also need
-- migration_2026-12_new_products.sql, run this file first.

ALTER TABLE `products` DROP FOREIGN KEY `products_ibfk_2`;
ALTER TABLE `products` DROP INDEX `product_brand`, DROP COLUMN `product_brand`;
DROP TABLE IF EXISTS `brands`;
