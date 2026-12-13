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
--  Janet Green Plastic Ventures — E-commerce Database
--  Import:  mysql -u root -p < database/janetgreen.sql
--  (or phpMyAdmin → Import). Creates the database `janetgreen`.
--
--  On shared hosting where you cannot CREATE DATABASE, create the DB in
--  cPanel first, then delete the two lines below (CREATE / USE) and import.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `janetgreen` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `janetgreen`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `product_images`, `password_resets`, `pending_payments`, `login_attempts`, `payment`, `orderdetails`, `orders`, `cart`, `products`,
                     `materials`, `brands`, `categories`, `customer`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Customers (user_role: 1 = admin, 2 = customer)
-- ---------------------------------------------------------------------
CREATE TABLE `customer` (
  `customer_id`      INT(11)      NOT NULL AUTO_INCREMENT,
  `customer_name`    VARCHAR(100) NOT NULL,
  `customer_email`   VARCHAR(50)  NOT NULL,
  `customer_pass`    VARCHAR(150) NOT NULL,
  `customer_country` VARCHAR(30)  NOT NULL,
  `customer_city`    VARCHAR(30)  NOT NULL,
  `customer_contact` VARCHAR(15)  NOT NULL,
  `customer_address` VARCHAR(255) DEFAULT NULL,
  `customer_image`   VARCHAR(100) DEFAULT NULL,
  `user_role`        INT(11)      NOT NULL DEFAULT 2,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catalogue taxonomies
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
  `cat_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `cat_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`cat_id`),
  UNIQUE KEY `cat_name` (`cat_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `materials` (
  `material_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `material_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`material_id`),
  UNIQUE KEY `material_name` (`material_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Products
-- ---------------------------------------------------------------------
CREATE TABLE `products` (
  `product_id`       INT(11)       NOT NULL AUTO_INCREMENT,
  `product_cat`      INT(11)       NOT NULL,
  `product_material` INT(11)       NOT NULL,
  `product_title`    VARCHAR(200)  NOT NULL,
  `product_price`    DECIMAL(10,2) NOT NULL,
  `product_stock`    INT(11)       NOT NULL DEFAULT 0,
  `product_desc`     TEXT          DEFAULT NULL,
  `product_image`    VARCHAR(100)  DEFAULT NULL,
  `product_keywords` VARCHAR(200)  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `product_cat` (`product_cat`),
  KEY `product_material` (`product_material`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`product_cat`)      REFERENCES `categories` (`cat_id`)      ON UPDATE CASCADE,
  CONSTRAINT `products_ibfk_3` FOREIGN KEY (`product_material`) REFERENCES `materials` (`material_id`)  ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Extra product photos (other angles). The main photo stays in
-- products.product_image; these show when the customer opens the gallery.
-- ---------------------------------------------------------------------
CREATE TABLE `product_images` (
  `image_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `product_id` INT(11)      NOT NULL,
  `image_file` VARCHAR(100) NOT NULL,
  `sort_order` INT(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`image_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Cart (guest carts by IP; logged-in carts by customer id)
-- ---------------------------------------------------------------------
CREATE TABLE `cart` (
  `cart_id` INT(11)     NOT NULL AUTO_INCREMENT,
  `p_id`    INT(11)     NOT NULL,
  `ip_add`  VARCHAR(50) NOT NULL,
  `c_id`    INT(11)     DEFAULT NULL,
  `qty`     INT(11)     NOT NULL DEFAULT 1,
  `added_at` TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`),
  KEY `p_id` (`p_id`),
  KEY `c_id` (`c_id`),
  KEY `ip_add` (`ip_add`),
  CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`p_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`c_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Orders (created only after a server-verified payment)
-- customer_id is SET NULL on account deletion so sales records survive.
-- ---------------------------------------------------------------------
CREATE TABLE `orders` (
  `order_id`         INT(11)       NOT NULL AUTO_INCREMENT,
  `customer_id`      INT(11)       DEFAULT NULL,
  `invoice_no`       INT(11)       NOT NULL,
  `order_date`       DATE          NOT NULL,
  `order_status`     VARCHAR(30)   NOT NULL DEFAULT 'paid',
  `delivery_method`  VARCHAR(20)   NOT NULL DEFAULT 'pickup',
  `delivery_fee`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `delivery_name`    VARCHAR(100)  DEFAULT NULL,
  `delivery_phone`   VARCHAR(15)   DEFAULT NULL,
  `delivery_address` VARCHAR(255)  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orderdetails` (
  `order_id`   INT(11)       NOT NULL,
  `product_id` INT(11)       NOT NULL,
  `qty`        INT(11)       NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `orderdetails_ibfk_1` FOREIGN KEY (`order_id`)   REFERENCES `orders` (`order_id`)     ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `orderdetails_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment` (
  `pay_id`       INT(11)       NOT NULL AUTO_INCREMENT,
  `amt`          DECIMAL(10,2) NOT NULL,
  `customer_id`  INT(11)       DEFAULT NULL,
  `order_id`     INT(11)       NOT NULL,
  `currency`     VARCHAR(5)    NOT NULL DEFAULT 'GHS',
  `channel`      VARCHAR(30)   DEFAULT NULL,
  `reference`    VARCHAR(100)  NOT NULL,
  `payment_date` DATETIME      NOT NULL,
  PRIMARY KEY (`pay_id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `customer_id` (`customer_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`order_id`)    REFERENCES `orders` (`order_id`)       ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Brute-force protection for the login form
-- ---------------------------------------------------------------------
CREATE TABLE `login_attempts` (
  `id`           INT(11)     NOT NULL AUTO_INCREMENT,
  `ip_add`       VARCHAR(50) NOT NULL,
  `email`        VARCHAR(50) NOT NULL,
  `attempted_at` DATETIME    NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ip_email` (`ip_add`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Password reset: one-time tokens (only a SHA-256 hash is stored)
-- ---------------------------------------------------------------------
CREATE TABLE `password_resets` (
  `id`          INT(11)     NOT NULL AUTO_INCREMENT,
  `customer_id` INT(11)     NOT NULL,
  `token_hash`  CHAR(64)    NOT NULL,
  `expires_at`  DATETIME    NOT NULL,
  `used_at`     DATETIME    DEFAULT NULL,
  `request_ip`  VARCHAR(50) DEFAULT NULL,
  `created_at`  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Checkouts waiting for payment. Lets the Paystack webhook complete an
-- order even if the customer never returns to the site after paying.
-- ---------------------------------------------------------------------
CREATE TABLE `pending_payments` (
  `reference`        VARCHAR(100)  NOT NULL,
  `customer_id`      INT(11)       NOT NULL,
  `amount_minor`     INT(11)       NOT NULL,
  `delivery_method`  VARCHAR(20)   NOT NULL,
  `delivery_fee`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `delivery_name`    VARCHAR(100)  NOT NULL,
  `delivery_phone`   VARCHAR(15)   NOT NULL,
  `delivery_address` VARCHAR(255)  NOT NULL,
  `status`           VARCHAR(20)   NOT NULL DEFAULT 'pending',
  `order_id`         INT(11)       DEFAULT NULL,
  `note`             VARCHAR(255)  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`reference`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `pending_payments_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Seed data
-- =====================================================================

-- Default administrator  →  email: admin@janetgreen.com   password: Admin@2026
-- CHANGE THIS PASSWORD after first login (My Account → Change Password).
INSERT INTO `customer` (`customer_name`, `customer_email`, `customer_pass`, `customer_country`, `customer_city`, `customer_contact`, `customer_address`, `user_role`) VALUES
('Store Administrator', 'admin@janetgreen.com', '$2y$10$bzE5BC0p/M7unGGIw9xx3uxWRBPV.yG.b6e8/6XoSxQVRn/LDYXgK', 'Ghana', 'Accra', '0200000000', 'Accra, Ghana', 1);

INSERT INTO `categories` (`cat_id`, `cat_name`) VALUES
(1, 'Pegs & Laundry'),
(2, 'Cutlery'),
(3, 'Kitchen Knives'),
(4, 'Chopping Boards'),
(5, 'Brooms & Mops'),
(6, 'Dustpans'),
(7, 'Plates, Bowls & Mugs'),
(8, 'Storage & Containers'),
(9, 'Cookware'),
(10, 'Kitchen Tools'),
(11, 'Drinkware & Jugs'),
(12, 'Basins & Bowls'),
(13, 'Bathroom Accessories');

INSERT INTO `materials` (`material_id`, `material_name`) VALUES
(1, 'Plastic'),
(2, 'Stainless Steel / Metal'),
(3, 'Ceramic'),
(4, 'Wood'),
(5, 'Natural Fibre'),
(6, 'Glass');

-- Sample catalogue (prices in GHS are placeholders — update from the admin panel)
INSERT INTO `products` (`product_cat`, `product_material`, `product_title`, `product_price`, `product_stock`, `product_desc`, `product_image`, `product_keywords`) VALUES
(1, 1, 'Plastic Clothes Pegs (24 pcs)', 15.00, 120, 'Strong, colourful plastic pegs with steel springs. Holds clothes firmly on the line, even in harmattan winds.', 'seed-01-plastic-pegs.jpg', 'pegs, clothes pegs, laundry, clips'),
(1, 2, 'Stainless Steel Clothes Pegs (20 pcs)', 35.00, 60, 'Rust-resistant stainless steel pegs that last for years outdoors.', 'seed-02-steel-pegs.jpg', 'pegs, steel pegs, laundry, metal'),
(1, 1, 'Plastic Laundry Basket (Large)', 65.00, 40, 'Ventilated laundry basket with side handles. 50-litre capacity.', 'seed-03-laundry-basket.jpg', 'laundry basket, basket, clothes'),
(2, 2, 'Stainless Steel Table Spoons (6 pcs)', 40.00, 80, 'Mirror-polished stainless steel table spoons. Dishwasher safe.', 'seed-04-spoons.jpg', 'spoons, cutlery, stainless'),
(2, 2, 'Stainless Steel Table Forks (6 pcs)', 40.00, 80, 'Mirror-polished stainless steel forks. Dishwasher safe.', 'seed-05-forks.jpg', 'forks, cutlery, stainless'),
(2, 2, '24-Piece Cutlery Set with Stand', 180.00, 25, 'Complete set: 6 knives, 6 forks, 6 spoons, 6 teaspoons with a matching stand.', 'seed-06-cutlery-set.jpg', 'cutlery set, spoons, forks, knives, gift'),
(2, 1, 'Disposable Plastic Cutlery Pack (50 pcs)', 25.00, 150, 'Ideal for parties, funerals, outdoor events and food vendors.', 'seed-07-disposable-cutlery.jpg', 'disposable, party, plastic spoons, events'),
(3, 2, 'Kitchen Chef Knife 8"', 45.00, 50, 'Sharp stainless steel blade with comfortable non-slip handle.', 'seed-08-chef-knife.jpg', 'knife, chef knife, kitchen'),
(3, 2, 'Paring Knife Set (3 pcs)', 55.00, 45, 'Three small knives for peeling, slicing vegetables and fruit.', 'seed-09-paring-knives.jpg', 'knife, paring knife, peeling, set'),
(4, 1, 'Plastic Chopping Board (Large)', 50.00, 70, 'Food-grade plastic board, easy to clean, knife-friendly surface.', 'seed-10-plastic-board.jpg', 'chopping board, cutting board, plastic'),
(4, 4, 'Wooden Chopping Board', 70.00, 30, 'Solid hardwood board, locally made. Oil occasionally to maintain.', 'seed-11-wooden-board.jpg', 'chopping board, wooden board, cutting board'),
(5, 1, 'Standing Broom with Long Handle', 45.00, 60, 'Soft bristles for tiles and terrazzo floors. Screw-on handle.', 'seed-12-soft-broom.jpg', 'broom, standing broom, soft broom, cleaning, sweeping'),
(5, 5, 'Local Sweeping Broom (Palm Fibre)', 15.00, 0, 'Traditional Ghanaian palm-fibre broom, tightly bound for long life. (Retired: replaced by the standing broom.)', 'seed-13-palm-broom.jpg', 'broom, local broom, sweeping, palm'),
(5, 1, 'Spin Mop with Bucket', 120.00, 20, '360° spin mop with wringer bucket and two microfibre heads.', 'seed-14-spin-mop.jpg', 'mop, spin mop, bucket, cleaning'),
(6, 1, 'Long-Handle Dustpan', 35.00, 55, 'Upright dustpan with long handle — no bending needed.', 'seed-15-long-dustpan.jpg', 'dustpan, long handle, cleaning'),
(6, 1, 'Dustpan & Brush Set', 25.00, 90, 'Compact dustpan with matching hand brush.', 'seed-16-dustpan-brush.jpg', 'dustpan, brush, cleaning'),
(7, 3, 'Ceramic Dinner Plates (6 pcs)', 120.00, 30, 'White ceramic dinner plates, 27 cm. Microwave safe.', 'seed-17-dinner-plates.jpg', 'plates, ceramic, dinner, dinnerware'),
(7, 3, 'Ceramic Soup Bowls (6 pcs)', 95.00, 30, 'Deep ceramic bowls for soup, light soup and stews.', 'seed-18-soup-bowls.jpg', 'bowls, ceramic, soup'),
(7, 3, 'Ceramic Mugs (Set of 4)', 80.00, 40, 'Classic 350 ml mugs for tea, coffee and Milo.', 'seed-19-mugs.jpg', 'mugs, cups, ceramic, tea'),
(8, 1, 'Plastic Food Containers (Set of 5)', 60.00, 75, 'Airtight, stackable food containers in five sizes.', 'seed-20-food-containers.jpg', 'containers, storage, food storage, plastic'),
(8, 1, 'Plastic Bucket 20L with Lid', 55.00, 65, 'Heavy-duty bucket with lid and handle for water storage and laundry.', 'seed-21-bucket.jpg', 'bucket, water, storage, plastic'),
(11, 6, 'Drinking Glasses (6 pcs)', 60.00, 50, 'Clear, sturdy 300 ml tumblers for water, juice and sobolo. Dishwasher safe.', 'seed-22-drinking-glasses.jpg', 'glasses, tumblers, cups, drinkware'),
(11, 1, 'Plastic Water Jug with Lid (2L)', 35.00, 80, 'BPA-free 2-litre jug with a snap lid and easy-pour spout. Fits in the fridge door.', 'seed-23-water-jug.jpg', 'jug, water jug, pitcher, plastic'),
(9, 2, 'Stainless Steel Cooking Pot Set (3 pcs)', 350.00, 20, 'Three heavy-base pots (18, 22 and 26 cm) with glass lids — for soups, stews, rice and banku.', 'seed-24-pot-set.jpg', 'pots, cooking pots, saucepan, cookware, set'),
(9, 2, 'Non-Stick Frying Pan (26cm)', 150.00, 30, 'Non-stick coated pan with a cool-touch handle. Works on gas and electric stoves.', 'seed-25-frying-pan.jpg', 'frying pan, pan, non-stick, cookware'),
(10, 2, 'Dish Drying Rack', 140.00, 25, 'Two-tier rust-resistant rack with cutlery holder and drip tray.', 'seed-26-dish-rack.jpg', 'dish rack, drying rack, plate rack, kitchen'),
(10, 2, 'Insulated Food Flask (3L)', 180.00, 30, 'Keeps jollof, stew and banku hot for hours. Stainless inner bowl, locking lid and carry handles.', 'seed-27-food-flask.jpg', 'food flask, food warmer, cooler, hot pot, insulated'),
(10, 1, 'Plastic Colander', 30.00, 70, 'Sturdy colander for washing rice, beans, vegetables and draining pasta.', 'seed-28-colander.jpg', 'colander, strainer, sieve, kitchen'),
(2, 2, 'Stainless Steel Teaspoons (12 pcs)', 45.00, 90, 'Polished teaspoons for tea, coffee, Milo and desserts. Dishwasher safe.', 'seed-29-teaspoons.jpg', 'teaspoons, spoons, cutlery, stainless'),
(12, 1, 'Plastic Washing Basins (Set of 3)', 75.00, 60, 'Three nesting basins (small, medium, large) for laundry, washing up and bathing.', 'seed-30-washing-basins.jpg', 'basin, bowl, washing bowl, plastic, laundry'),
(1, 1, 'Plastic Clothes Hangers (12 pcs)', 30.00, 100, 'Strong hangers with notches for straps and a bar for trousers.', 'seed-31-hangers.jpg', 'hangers, clothes hangers, wardrobe, laundry'),
(8, 1, 'Plastic Storage Boxes with Lids (Set of 3)', 150.00, 35, 'Stackable clear boxes with clip-on lids for clothes, toys and documents.', 'seed-32-storage-boxes.jpg', 'storage box, boxes, lid, organiser, plastic'),
(8, 1, 'Rice & Grain Storage Container (10kg)', 85.00, 40, 'Airtight container with a measuring cup — keeps rice, gari and beans dry and free from weevils.', 'seed-33-rice-container.jpg', 'rice container, grain storage, gari, airtight'),
(8, 1, 'Water Storage Container with Tap (20L)', 120.00, 30, 'Food-grade 20-litre container with a leak-proof tap — for drinking water, handwashing and events.', 'seed-34-water-container.jpg', 'water container, tap, dispenser, storage, veronica'),
(13, 1, 'Plastic Soap Dish', 15.00, 120, 'Draining soap dish that keeps bar soap dry and lasting longer.', 'seed-35-soap-dish.jpg', 'soap dish, soap holder, bathroom'),
(13, 3, 'Ceramic Toothbrush Holder', 40.00, 45, 'Glazed ceramic holder with slots for four toothbrushes and toothpaste.', 'seed-36-toothbrush-holder.jpg', 'toothbrush holder, bathroom, ceramic');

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
