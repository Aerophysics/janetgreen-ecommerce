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

-- Adds the password-reset and pending-payment tables to an EXISTING janetgreen database.
-- New installs don't need this: janetgreen.sql already contains them.
USE `janetgreen`;

CREATE TABLE IF NOT EXISTS `password_resets` (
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
CREATE TABLE IF NOT EXISTS `pending_payments` (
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

