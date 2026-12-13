<?php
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
