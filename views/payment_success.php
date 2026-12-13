<?php
/*
 * AI Declaration (Payment)
 * Your contribution: 75%
 *     I handled the Paystack account, keys and webhook set-up, choosing Mobile Money plus card, and
 *     testing live payments.
 *     Why I did this myself: the payment accounts and money flow belong to the owner and me, and I had
 *     to be sure every payment is recorded correctly.
 * AI contribution: 25% (Claude by Anthropic, through Claude Code)
 *     AI drafted the Paystack initialise, verify and webhook code from my instructions.
 *     Why AI: to follow Paystack's API documentation accurately and verify payments on the server.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
require_once __DIR__ . '/../core/core.php';

$orderId = positive_int($_GET['order_id'] ?? null);
$orders  = new OrderController();
$isGuest = !is_logged_in();
if ($isGuest) {
    $order = ($orderId && guest_can_view_order($orderId)) ? $orders->getOrderById($orderId) : null;
} else {
    $order = $orderId ? $orders->getOrderForViewer($orderId, current_customer_id(), is_admin()) : null;
}
if (!$order) {
    flash('error', 'Order not found.');
    redirect($isGuest ? 'index.php' : 'views/account/my_account.php');
}
$pageTitle = 'Order Confirmed';

require __DIR__ . '/layout/header.php';
?>

<ol class="steps"><li class="done">Cart</li><li class="done">Details</li><li class="done">Payment</li><li class="on">Done</li></ol>

<div class="success-banner">
    <div class="tick">✓</div>
    <div>
        <h1>Thank you! Your payment was successful.</h1>
        <p>Your order <strong>#<?= e($order['invoice_no']) ?></strong> has been received.
           We will call you when it is ready for pickup at our shop.</p>
    </div>
</div>

<?php if ($isGuest): ?>
    <div class="co-guest">
        <div>
            <strong>Want to track this order later?</strong>
            <span>Create an account with <strong><?= e($order['customer_email']) ?></strong> and this order will appear under My Orders.</span>
        </div>
        <a class="btn btn-outline btn-square" href="<?= e(url('views/login.php#create-account')) ?>">Create account</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/invoice.php'; ?>

<div class="cart-actions">
    <button class="btn btn-outline" onclick="window.print()">Print invoice</button>
    <span class="spacer"></span>
    <?php if (!$isGuest): ?><a class="btn btn-outline" href="<?= e(url('views/account/my_account.php')) ?>">My orders</a><?php endif; ?>
    <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Continue shopping</a>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
