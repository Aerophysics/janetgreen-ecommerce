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
require_post();
verify_csrf();

// Accepts either a single product_id (row "Remove" button) or remove[] checkboxes.
$ids = isset($_POST['remove']) && is_array($_POST['remove']) ? $_POST['remove'] : [$_POST['product_id'] ?? null];

$cart    = new CartController();
$removed = 0;
foreach ($ids as $raw) {
    $pid = positive_int($raw);
    if ($pid && $cart->removeFromCart($pid, guest_bag_key(), cart_customer_id())) {
        $removed++;
    }
}

flash($removed ? 'success' : 'error', $removed ? "Removed $removed item(s) from your cart." : 'Select at least one item to remove.');
redirect('views/cart.php');
