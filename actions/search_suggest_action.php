<?php
/**
 * Search-box suggestions (GET ?q=...), used by js/cart.js while the customer types.
 * Returns up to 6 in-stock products as JSON: title, category, price, photo and link.
 */
require_once __DIR__ . '/../core/core.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$q    = clean((string) ($_GET['q'] ?? ''));
$rows = (new ProductController())->suggestProducts($q);

echo json_encode(['items' => array_map(fn($p) => [
    'title'    => $p['product_title'],
    'category' => $p['cat_name'],
    'price'    => money($p['product_price']),
    'image'    => product_image_url($p['product_image']),
    'url'      => url('views/single_product.php?pro_id=' . (int) $p['product_id']),
], $rows)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
