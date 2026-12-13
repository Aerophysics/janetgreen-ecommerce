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

$qtys = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];
$ids  = is_array($_POST['update'] ?? null) ? $_POST['update'] : [];

$cart     = new CartController();
$warnings = [];
$invalid  = false;

foreach ($ids as $i => $rawId) {
    $pid = positive_int($rawId);
    $qty = positive_int($qtys[$i] ?? null);
    if (!$pid || !$qty || $qty > 999) {
        $invalid = true;
        continue;
    }
    if ($w = $cart->updateQty($pid, $qty, guest_bag_key(), cart_customer_id())) {
        $warnings[] = $w;
    }
}

if ($invalid || $warnings) {
    flash('error', trim(($invalid ? 'Quantities must be whole numbers from 1 to 999. ' : '') . implode(' ', $warnings)));
} else {
    flash('success', 'Cart updated.');
}
redirect('views/cart.php');
