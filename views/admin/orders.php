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

$status    = clean($_GET['status'] ?? '');
$orders    = (new OrderController())->getAllOrders($status);
$pageTitle = 'Manage Orders';

require __DIR__ . '/../layout/header.php';
?>

<div class="toolbar">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="muted"><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?><?= $status ? ' · ' . e($status) : '' ?></p>
    </div>
</div>

<div class="chips">
    <a href="<?= e(url('views/admin/orders.php')) ?>" class="<?= $status === '' ? 'on' : '' ?>">All</a>
    <?php foreach (ORDER_STATUSES as $s): ?>
        <a href="?status=<?= e(urlencode($s)) ?>" class="<?= $status === $s ? 'on' : '' ?>"><?= e(ucwords($s)) ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$orders): ?>
    <div class="empty">No orders found.</div>
<?php else: ?>
<div class="table-wrap card">
<table class="table">
    <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Receive</th><th>Paid via</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td>#<?= e($o['invoice_no']) ?></td>
            <td><?= e(date('j M Y', strtotime($o['order_date']))) ?></td>
            <td><?= e($o['customer_name'] ?? 'Deleted account') ?><br><small class="muted"><?= e($o['customer_email'] ?? '') ?></small></td>
            <td><?= e(ucfirst($o['delivery_method'])) ?></td>
            <td><?= e($o['channel'] === 'mobile_money' ? 'Mobile Money' : ucfirst((string) $o['channel'])) ?></td>
            <td class="num"><?= e(money($o['amt'])) ?></td>
            <td><span class="status status-<?= e(str_replace(' ', '-', $o['order_status'])) ?>"><?= e(ucwords($o['order_status'])) ?></span></td>
            <td><a class="btn btn-sm" href="<?= e(url('views/admin/order.php?order_id=' . (int) $o['order_id'])) ?>">Manage</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
