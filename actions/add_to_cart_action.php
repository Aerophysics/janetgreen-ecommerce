<?php
/**
 * Add to cart. Uses POST + CSRF token (rather than a GET link) so another
 * site cannot silently add items to a visitor's cart.
 */
require_once __DIR__ . '/../core/core.php';
require_post();
verify_csrf();

$pid = positive_int($_POST['product_id'] ?? null);
$qty = positive_int($_POST['qty'] ?? 1) ?? 1;

if (!$pid) {
    flash('error', 'Invalid product.');
    redirect_back();
}

$result = (new CartController())->addToCart($pid, $qty, guest_bag_key(), cart_customer_id());

// Success shows the "My bag" panel (see below); only errors need a message.
if (!$result['success']) {
    flash('error', $result['error']);
}

if ($result['success']) {
    $_SESSION['open_minicart'] = true;   // show the "My bag" panel on the next page
}
if (($_POST['go_to_cart'] ?? '') === '1' && $result['success']) {
    redirect('views/cart.php');
}
redirect_back();
