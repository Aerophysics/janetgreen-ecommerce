<?php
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
