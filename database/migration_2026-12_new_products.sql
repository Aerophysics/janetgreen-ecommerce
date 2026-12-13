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

-- Adds 15 new products, 4 new categories and the Glass material to an existing
-- janetgreen database (a fresh import of janetgreen.sql already includes them).
-- Run migration_2026-12_remove_brands.sql first. Safe to run once. Prices are placeholders — update from the admin panel.

INSERT INTO `categories` (`cat_name`)
SELECT n FROM (SELECT 'Cookware' AS n UNION ALL SELECT 'Kitchen Tools' UNION ALL SELECT 'Drinkware & Jugs'
               UNION ALL SELECT 'Basins & Bowls' UNION ALL SELECT 'Bathroom Accessories') x
WHERE n NOT IN (SELECT cat_name FROM `categories`);

INSERT INTO `materials` (`material_name`)
SELECT 'Glass' FROM DUAL WHERE 'Glass' NOT IN (SELECT material_name FROM `materials`);

INSERT INTO `products` (`product_cat`, `product_material`, `product_title`, `product_price`, `product_stock`, `product_desc`, `product_image`, `product_keywords`)
SELECT c.cat_id, m.material_id, t.title, t.price, t.stock, t.descr, t.img, t.kw
FROM (
  SELECT 'Drinking Glasses (6 pcs)' title, 'Drinkware & Jugs' cat, 'Glass' mat, 60.00 price, 50 stock, 'Clear, sturdy 300 ml tumblers for water, juice and sobolo. Dishwasher safe.' descr, 'seed-22-drinking-glasses.jpg' img, 'glasses, tumblers, cups, drinkware' kw
  UNION ALL SELECT 'Plastic Water Jug with Lid (2L)', 'Drinkware & Jugs', 'Plastic', 35.00, 80, 'BPA-free 2-litre jug with a snap lid and easy-pour spout. Fits in the fridge door.', 'seed-23-water-jug.jpg', 'jug, water jug, pitcher, plastic'
  UNION ALL SELECT 'Stainless Steel Cooking Pot Set (3 pcs)', 'Cookware', 'Stainless Steel / Metal', 350.00, 20, 'Three heavy-base pots (18, 22 and 26 cm) with glass lids — for soups, stews, rice and banku.', 'seed-24-pot-set.jpg', 'pots, cooking pots, saucepan, cookware, set'
  UNION ALL SELECT 'Non-Stick Frying Pan (26cm)', 'Cookware', 'Stainless Steel / Metal', 150.00, 30, 'Non-stick coated pan with a cool-touch handle. Works on gas and electric stoves.', 'seed-25-frying-pan.jpg', 'frying pan, pan, non-stick, cookware'
  UNION ALL SELECT 'Dish Drying Rack', 'Kitchen Tools', 'Stainless Steel / Metal', 140.00, 25, 'Two-tier rust-resistant rack with cutlery holder and drip tray.', 'seed-26-dish-rack.jpg', 'dish rack, drying rack, plate rack, kitchen'
  UNION ALL SELECT 'Insulated Food Flask (3L)', 'Kitchen Tools', 'Stainless Steel / Metal', 180.00, 30, 'Keeps jollof, stew and banku hot for hours. Stainless inner bowl, locking lid and carry handles.', 'seed-27-food-flask.jpg', 'food flask, food warmer, cooler, hot pot, insulated'
  UNION ALL SELECT 'Plastic Colander', 'Kitchen Tools', 'Plastic', 30.00, 70, 'Sturdy colander for washing rice, beans, vegetables and draining pasta.', 'seed-28-colander.jpg', 'colander, strainer, sieve, kitchen'
  UNION ALL SELECT 'Stainless Steel Teaspoons (12 pcs)', 'Cutlery', 'Stainless Steel / Metal', 45.00, 90, 'Polished teaspoons for tea, coffee, Milo and desserts. Dishwasher safe.', 'seed-29-teaspoons.jpg', 'teaspoons, spoons, cutlery, stainless'
  UNION ALL SELECT 'Plastic Washing Basins (Set of 3)', 'Basins & Bowls', 'Plastic', 75.00, 60, 'Three nesting basins (small, medium, large) for laundry, washing up and bathing.', 'seed-30-washing-basins.jpg', 'basin, bowl, washing bowl, plastic, laundry'
  UNION ALL SELECT 'Plastic Clothes Hangers (12 pcs)', 'Pegs & Laundry', 'Plastic', 30.00, 100, 'Strong hangers with notches for straps and a bar for trousers.', 'seed-31-hangers.jpg', 'hangers, clothes hangers, wardrobe, laundry'
  UNION ALL SELECT 'Plastic Storage Boxes with Lids (Set of 3)', 'Storage & Containers', 'Plastic', 150.00, 35, 'Stackable clear boxes with clip-on lids for clothes, toys and documents.', 'seed-32-storage-boxes.jpg', 'storage box, boxes, lid, organiser, plastic'
  UNION ALL SELECT 'Rice & Grain Storage Container (10kg)', 'Storage & Containers', 'Plastic', 85.00, 40, 'Airtight container with a measuring cup — keeps rice, gari and beans dry and free from weevils.', 'seed-33-rice-container.jpg', 'rice container, grain storage, gari, airtight'
  UNION ALL SELECT 'Water Storage Container with Tap (20L)', 'Storage & Containers', 'Plastic', 120.00, 30, 'Food-grade 20-litre container with a leak-proof tap — for drinking water, handwashing and events.', 'seed-34-water-container.jpg', 'water container, tap, dispenser, storage, veronica'
  UNION ALL SELECT 'Plastic Soap Dish', 'Bathroom Accessories', 'Plastic', 15.00, 120, 'Draining soap dish that keeps bar soap dry and lasting longer.', 'seed-35-soap-dish.jpg', 'soap dish, soap holder, bathroom'
  UNION ALL SELECT 'Ceramic Toothbrush Holder', 'Bathroom Accessories', 'Ceramic', 40.00, 45, 'Glazed ceramic holder with slots for four toothbrushes and toothpaste.', 'seed-36-toothbrush-holder.jpg', 'toothbrush holder, bathroom, ceramic'
) t
JOIN `categories` c ON c.cat_name = t.cat
JOIN `materials` m  ON m.material_name = t.mat
WHERE t.title NOT IN (SELECT product_title FROM `products`);
