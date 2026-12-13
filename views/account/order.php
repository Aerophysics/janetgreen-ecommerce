<?php
/*
 * AI Declaration (Customer views)
 * Your contribution: 70%
 *     I handled the page list and flow, what each page shows, the pickup-only and no-returns wording,
 *     contact details and policies, the reference designs I chose, every layout fix I asked for, and
 *     testing each page on phone and desktop.
 *     Why I did this myself: the look, wording and flow of the shop must match the owner's business
 *     and what customers in Accra expect.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the HTML/PHP page templates and form markup, from my page designs from my
 *     instructions.
 *     Why AI: to turn my page designs into consistent markup quickly.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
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
