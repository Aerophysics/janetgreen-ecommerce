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

-- =====================================================================
--  Janet Green — pickup only (December 2026)
--  The shop no longer delivers. New order statuses:
--    paid → processing → ready for pickup → collected  (or cancelled)
--  Run once on an existing database (phpMyAdmin → SQL). Safe to re-run.
--  Old delivery orders keep their delivery details on the invoice.
-- =====================================================================
UPDATE `orders` SET `order_status` = 'ready for pickup' WHERE `order_status` = 'out for delivery';
UPDATE `orders` SET `order_status` = 'collected'        WHERE `order_status` = 'delivered';
