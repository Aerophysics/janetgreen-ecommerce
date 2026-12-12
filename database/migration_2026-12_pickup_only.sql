-- =====================================================================
--  Janet Green — pickup only (December 2026)
--  The shop no longer delivers. New order statuses:
--    paid → processing → ready for pickup → collected  (or cancelled)
--  Run once on an existing database (phpMyAdmin → SQL). Safe to re-run.
--  Old delivery orders keep their delivery details on the invoice.
-- =====================================================================
UPDATE `orders` SET `order_status` = 'ready for pickup' WHERE `order_status` = 'out for delivery';
UPDATE `orders` SET `order_status` = 'collected'        WHERE `order_status` = 'delivered';
