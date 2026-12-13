<?php
/*
 * AI Declaration (Actions)
 * Your contribution: 70%
 *     I handled what each form does, the validation rules (real emails, Ghana phone numbers, no stray
 *     spaces) and guest checkout.
 *     Why I did this myself: these rules decide what customers and the owner can do on the site.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the request handling and validation code from my instructions.
 *     Why AI: to apply the same safe pattern (CSRF check, validation, redirect) to every form.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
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
