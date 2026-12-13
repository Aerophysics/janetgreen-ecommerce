<?php
/*
 * AI Declaration (Admin views)
 * Your contribution: 75%
 *     I handled what the owner needs to manage (products, stock, categories, materials, orders,
 *     customers), the admin workflow, and testing it with real data.
 *     Why I did this myself: these screens follow the functionalities agreed and signed with the
 *     owner.
 * AI contribution: 25% (Claude by Anthropic, through Claude Code)
 *     AI drafted the admin table and form templates from my instructions.
 *     Why AI: the tables and forms are repetitive, so AI drafted them from my list of fields.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
require_once __DIR__ . '/../../core/core.php';
require_admin();

$orderId = positive_int($_GET['order_id'] ?? null);
$order   = $orderId ? (new OrderController())->getOrderById($orderId) : null;
if (!$order) {
    flash('error', 'Order not found.');
    redirect('views/admin/orders.php');
}
$pageTitle = 'Order #' . $order['invoice_no'];

require __DIR__ . '/../layout/header.php';
?>

<nav class="breadcrumb"><a href="<?= e(url('views/admin/orders.php')) ?>">Orders</a> / <span>#<?= e($order['invoice_no']) ?></span></nav>

<div class="cart-layout">
    <div><?php require __DIR__ . '/../partials/invoice.php'; ?></div>

    <aside class="card summary">
        <h3>Update status</h3>
        <form action="<?= e(url('actions/update_order_status_action.php')) ?>" method="POST" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
            <div class="field">
                <label for="order_status">Order status</label>
                <select id="order_status" name="order_status">
                    <?php foreach (ORDER_STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>><?= e(ucwords($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-block">Save status</button>
        </form>

        <h3>Customer</h3>
        <p><?= e($order['customer_name'] ?? 'Deleted account') ?><br>
           <?php if (!empty($order['customer_email'])): ?><a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a><br><?php endif; ?>
           <?php if ($order['delivery_phone']): ?><a href="tel:<?= e(preg_replace('/\s+/', '', $order['delivery_phone'])) ?>"><?= e($order['delivery_phone']) ?></a><?php endif; ?></p>
        <button class="btn btn-outline btn-block" onclick="window.print()">Print invoice</button>
    </aside>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
