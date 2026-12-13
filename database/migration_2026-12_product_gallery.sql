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
--  Janet Green — product photo gallery (December 2026)
--  Each product keeps its main photo in products.product_image; extra
--  angles live in product_images. The shop shows the main photo first and
--  the other angles when the customer clicks it.
--  Also retires the palm-fibre "local broom" (the standing broom replaces
--  it). It stays in the database because past orders include it.
--  Run once on an existing database (phpMyAdmin → SQL). Safe to re-run.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `product_images` (
  `image_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `product_id` INT(11)      NOT NULL,
  `image_file` VARCHAR(100) NOT NULL,
  `sort_order` INT(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`image_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Angles 2–4 for the products that have a photo set (seed-NN-name-2/3/4.jpg)
INSERT INTO `product_images` (`product_id`, `image_file`, `sort_order`)
SELECT p.`product_id`, CONCAT(SUBSTRING(p.`product_image`, 1, CHAR_LENGTH(p.`product_image`) - 4), '-', n.k, '.jpg'), n.k
FROM `products` p
JOIN (SELECT 2 AS k UNION ALL SELECT 3 UNION ALL SELECT 4) n
WHERE p.`product_image` IN (
    'seed-01-plastic-pegs.jpg', 'seed-02-steel-pegs.jpg', 'seed-06-cutlery-set.jpg', 'seed-08-chef-knife.jpg',
    'seed-10-plastic-board.jpg', 'seed-11-wooden-board.jpg', 'seed-12-soft-broom.jpg', 'seed-14-spin-mop.jpg',
    'seed-15-long-dustpan.jpg', 'seed-16-dustpan-brush.jpg', 'seed-21-bucket.jpg', 'seed-23-water-jug.jpg',
    'seed-25-frying-pan.jpg', 'seed-27-food-flask.jpg', 'seed-28-colander.jpg', 'seed-33-rice-container.jpg',
    'seed-35-soap-dish.jpg', 'seed-36-toothbrush-holder.jpg',
    'seed-03-laundry-basket.jpg', 'seed-04-spoons.jpg', 'seed-05-forks.jpg', 'seed-07-disposable-cutlery.jpg',
    'seed-09-paring-knives.jpg', 'seed-17-dinner-plates.jpg', 'seed-18-soup-bowls.jpg', 'seed-19-mugs.jpg',
    'seed-20-food-containers.jpg', 'seed-22-drinking-glasses.jpg', 'seed-24-pot-set.jpg', 'seed-26-dish-rack.jpg',
    'seed-29-teaspoons.jpg', 'seed-31-hangers.jpg', 'seed-32-storage-boxes.jpg',
    'seed-30-washing-basins.jpg', 'seed-34-water-container.jpg')
  AND NOT EXISTS (SELECT 1 FROM `product_images` x WHERE x.`product_id` = p.`product_id`
                  AND x.`image_file` = CONCAT(SUBSTRING(p.`product_image`, 1, CHAR_LENGTH(p.`product_image`) - 4), '-', n.k, '.jpg'));

-- Standing broom replaces the local palm broom
UPDATE `products` SET `product_stock` = 0 WHERE `product_image` = 'seed-13-palm-broom.jpg';
UPDATE `products` SET `product_title` = 'Standing Broom with Long Handle',
                      `product_keywords` = 'broom, standing broom, soft broom, cleaning, sweeping'
WHERE `product_image` = 'seed-12-soft-broom.jpg';
