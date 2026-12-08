<?php
require_once __DIR__ . '/../core/core.php';
require_login();

$orderId = positive_int($_GET['order_id'] ?? null);
$order   = $orderId ? (new OrderController())->getOrderForViewer($orderId, current_customer_id(), is_admin()) : null;
if (!$order) {
    flash('error', 'Order not found.');
    redirect('views/account/my_account.php');
}
$pageTitle = 'Order Confirmed';

require __DIR__ . '/layout/header.php';
?>

<ol class="steps"><li class="done">Cart</li><li class="done">Delivery</li><li class="done">Payment</li><li class="on">Done</li></ol>

<div class="success-banner">
    <div class="tick">✓</div>
    <div>
        <h1>Thank you! Your payment was successful.</h1>
        <p>Your order <strong>#<?= e($order['invoice_no']) ?></strong> has been received.
           <?= $order['delivery_method'] === 'delivery' ? 'We will call you to arrange delivery.' : 'We will call you when it is ready for pickup.' ?></p>
    </div>
</div>

<?php require __DIR__ . '/partials/invoice.php'; ?>

<div class="cart-actions">
    <button class="btn btn-outline" onclick="window.print()">Print invoice</button>
    <span class="spacer"></span>
    <a class="btn btn-outline" href="<?= e(url('views/account/my_account.php')) ?>">My orders</a>
    <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Continue shopping</a>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
