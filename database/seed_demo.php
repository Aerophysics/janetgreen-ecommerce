<?php
/*
 * AI Declaration (Database)
 * Your contribution: 70%
 *     I handled the products, categories, prices and stock, and deciding what each table must hold.
 *     Why I did this myself: the product data and business rules come from the owner's real stock.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the SQL schema, migration and seed scripts from my instructions.
 *     Why AI: to write the SQL statements and keys consistently.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Demo data for testing — NOT for the live site.
 *
 *   Add:     php database/seed_demo.php
 *   Remove:  php database/seed_demo.php --remove
 *
 * Creates two demo customer accounts and 7 sample paid orders (payment references start
 * with "DEMO-") spread over recent months, so the admin dashboard, order pages and
 * customer accounts have data to show. Product stock is restored afterwards.
 * This folder is blocked from the web by database/.htaccess, so it can only run from Terminal.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}
$root = dirname(__DIR__);
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
$_SERVER['SCRIPT_NAME']     = '/index.php';
require $root . '/core/core.php';

$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$demoEmails = ['customer@janetgreen.com', 'kofi@janetgreen.com'];

function remove_demo(mysqli $db, array $emails): void
{
    $db->query("DELETE o FROM orders o JOIN payment p ON p.order_id = o.order_id WHERE p.reference LIKE 'DEMO-%'");
    foreach ($emails as $em) {
        $stmt = $db->prepare('DELETE FROM customer WHERE customer_email = ?');
        $stmt->bind_param('s', $em);
        $stmt->execute();
    }
}

if (in_array('--remove', $argv, true)) {
    remove_demo($db, $demoEmails);
    echo "Demo customers and DEMO- orders removed.\n";
    exit;
}

remove_demo($db, $demoEmails);   // start clean so the script can be re-run

$cc    = new CustomerController();
$ama   = $cc->register(['name' => 'Ama Mensah',   'email' => 'customer@janetgreen.com', 'password' => 'Customer2026', 'country' => 'Ghana', 'city' => 'Accra', 'contact' => '0241112222', 'address' => '12 Oxford Street, Osu']);
$kofi  = $cc->register(['name' => 'Kofi Boateng', 'email' => 'kofi@janetgreen.com',     'password' => 'Customer2026', 'country' => 'Ghana', 'city' => 'Tema',  'contact' => '0207778888', 'address' => 'Community 11, Tema']);
$amaId = (int) $ama['customer']['customer_id'];
$kofiId = (int) $kofi['customer']['customer_id'];

// [customer, [product_id => qty], delivery?, channel, status, months ago]
$orders = [
    [$amaId,  [1 => 2, 13 => 1],   true,  'mobile_money', 'delivered',        4],
    [$kofiId, [6 => 1],            false, 'card',         'delivered',        3],
    [$amaId,  [17 => 1, 19 => 1],  true,  'mobile_money', 'delivered',        2],
    [$kofiId, [12 => 1, 15 => 1],  true,  'mobile_money', 'delivered',        1],
    [$amaId,  [20 => 2, 21 => 1],  false, 'card',         'out for delivery', 0],
    [$kofiId, [1 => 3, 7 => 2],    true,  'mobile_money', 'processing',       0],
    [$amaId,  [8 => 1, 10 => 1],   false, 'mobile_money', 'paid',             0],
];

$stockBefore = [];
foreach ($db->query('SELECT product_id, product_stock FROM products') as $r) {
    $stockBefore[(int) $r['product_id']] = (int) $r['product_stock'];
}

$cart = new CartClass();
$orderModel = new OrderClass();
foreach ($orders as $i => [$cid, $items, $delivery, $channel, $status, $monthsAgo]) {
    foreach ($items as $pid => $qty) {
        $cart->addToCart($pid, $qty, '', $cid);
    }
    $fee   = $delivery ? (float) DELIVERY_FEE : 0.0;
    $total = $cart->getCartTotal('', $cid) + $fee;
    $who   = $cid === $amaId ? ['Ama Mensah', '0241112222', '12 Oxford Street, Osu, Accra'] : ['Kofi Boateng', '0207778888', 'Community 11, Tema'];
    $oid = $orderModel->processPayment($cid, '', 'DEMO-' . ($i + 1) . '-' . bin2hex(random_bytes(3)), $total, 'GHS', $channel, [
        'method' => $delivery ? 'delivery' : 'pickup', 'fee' => $fee, 'name' => $who[0], 'phone' => $who[1],
        'address' => $delivery ? $who[2] : 'Pickup at shop — ' . STORE_ADDRESS,
    ]);
    $days = $monthsAgo * 30 + ($monthsAgo === 0 ? $i % 3 : 0);
    $db->query("UPDATE orders SET order_status = '" . $db->real_escape_string($status) . "', order_date = DATE_SUB(CURDATE(), INTERVAL $days DAY) WHERE order_id = $oid");
    $db->query("UPDATE payment SET payment_date = DATE_SUB(NOW(), INTERVAL $days DAY) WHERE order_id = $oid");
}

// Put stock back exactly as it was (demo orders shouldn't change the real catalogue)
foreach ($stockBefore as $pid => $stock) {
    $db->query("UPDATE products SET product_stock = $stock WHERE product_id = $pid");
}

echo "Demo data added: 2 customers, " . count($orders) . " orders.\n";
echo "  customer@janetgreen.com / Customer2026\n  kofi@janetgreen.com     / Customer2026\n";
