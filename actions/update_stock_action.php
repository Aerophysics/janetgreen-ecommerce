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
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id    = positive_int($_POST['product_id'] ?? null);
$stock = filter_var($_POST['product_stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

if (!$id || $stock === false) {
    flash('error', 'Enter a valid stock quantity (0 or more).');
    redirect_back('views/admin/products.php');
}

$result = (new ProductController())->updateStock($id, (int) $stock);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Stock updated.' : $result['error']);
redirect_back('views/admin/products.php');
