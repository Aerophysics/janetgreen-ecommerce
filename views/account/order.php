<?php
require_once __DIR__ . '/../../core/core.php';
require_login();

$orderId = positive_int($_GET['order_id'] ?? null);
// Ownership check: customers can only open their own orders.
$order   = $orderId ? (new OrderController())->getOrderForViewer($orderId, current_customer_id(), is_admin()) : null;
if (!$order) {
    flash('error', 'Order not found.');
    redirect('views/account/my_account.php');
}
$pageTitle = 'Order #' . $order['invoice_no'];

require __DIR__ . '/../layout/header.php';
?>

<nav class="breadcrumb"><a href="<?= e(url('views/account/my_account.php')) ?>">My account</a> / <span>Order #<?= e($order['invoice_no']) ?></span></nav>

<?php require __DIR__ . '/../partials/invoice.php'; ?>

<div class="cart-actions">
    <button class="btn btn-outline" onclick="window.print()">Print invoice</button>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
