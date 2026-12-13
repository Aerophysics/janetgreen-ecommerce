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

$stats     = (new OrderController())->dashboardStats();
$pc        = new ProductController();
$lowStock  = $pc->getLowStock(LOW_STOCK_THRESHOLD);
$customers = (new CustomerController())->countCustomers();
$products  = $pc->countProducts();
$maxMonth  = max(1, max(array_column($stats['monthly'], 'total')));
$byStatus  = $stats['by_status'];
$toFulfil  = ($byStatus['paid'] ?? 0) + ($byStatus['processing'] ?? 0);
$avgOrder  = $stats['orders'] ? $stats['revenue'] / max(1, $stats['orders'] - ($byStatus['cancelled'] ?? 0)) : 0;
$hour      = (int) date('G');
$greeting  = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$statusLabels = ['paid' => 'New (paid)', 'processing' => 'Processing', 'ready for pickup' => 'Ready for pickup',
                 'collected' => 'Collected', 'cancelled' => 'Cancelled'];
$pageTitle = 'Admin Dashboard';

require __DIR__ . '/../layout/header.php';
?>

<section class="dash-head">
    <div>
        <span class="eyebrow-dark">Admin · <?= e(date('l j F Y')) ?></span>
        <h1 class="display"><?= fancy($greeting . ', ' . explode(' ', $_SESSION['customer_name'])[0]) ?></h1>
        <p class="muted">Here's how Janet Green Plastic Ventures is doing.</p>
    </div>
    <div class="dash-actions">
        <a class="btn btn-square" href="<?= e(url('views/admin/product.php')) ?>">+ Add product</a>
        <a class="btn btn-outline btn-square" href="<?= e(url('views/admin/orders.php')) ?>">View orders</a>
        <a class="btn btn-outline btn-square" href="<?= e(url('index.php')) ?>" target="_blank">View store ↗</a>
    </div>
</section>

<!-- KPI tiles -------------------------------------------------------------->
<section class="kpis">
    <div class="kpi kpi-dark">
        <span>Total sales</span>
        <strong><?= e(money($stats['revenue'])) ?></strong>
        <small>Today: <?= e(money($stats['revenue_today'])) ?></small>
    </div>
    <a class="kpi" href="<?= e(url('views/admin/orders.php')) ?>">
        <span>Orders</span>
        <strong><?= (int) $stats['orders'] ?></strong>
        <small class="<?= $toFulfil ? 'warn' : '' ?>"><?= (int) $toFulfil ?> waiting to be fulfilled</small>
    </a>
    <div class="kpi">
        <span>Average order</span>
        <strong><?= e(money($avgOrder)) ?></strong>
        <small>Per paid order</small>
    </div>
    <a class="kpi" href="<?= e(url('views/admin/customers.php')) ?>">
        <span>Customers</span>
        <strong><?= (int) $customers ?></strong>
        <small>Registered accounts</small>
    </a>
    <a class="kpi" href="<?= e(url('views/admin/products.php')) ?>">
        <span>Products</span>
        <strong><?= (int) $products ?></strong>
        <small class="<?= $lowStock ? 'warn' : '' ?>"><?= count($lowStock) ?> low on stock</small>
    </a>
</section>

<!-- Sales chart + order status --------------------------------------------->
<div class="dash-row dash-row-wide">
    <section class="panel">
        <div class="panel-head"><h2>Sales — last 6 months</h2><span class="muted">GH₵, excluding cancelled orders</span></div>
        <div class="chart" role="img" aria-label="Monthly sales for the last six months">
            <?php foreach ($stats['monthly'] as $i => $m): $last = $i === count($stats['monthly']) - 1; ?>
                <div class="chart-col<?= $last ? ' is-current' : '' ?>">
                    <span class="chart-val"><?= $m['total'] > 0 ? e(number_format($m['total'], 0)) : '–' ?></span>
                    <div class="chart-bar" style="height: <?= max(2, round($m['total'] / $maxMonth * 100)) ?>%"></div>
                    <span class="chart-label"><?= e($m['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Orders by status</h2><a class="account-link" href="<?= e(url('views/admin/orders.php')) ?>">Manage</a></div>
        <?php if (!$stats['orders']): ?>
            <p class="muted">No orders yet. They'll appear here as soon as customers pay.</p>
        <?php else: ?>
            <ul class="status-bars">
                <?php foreach ($statusLabels as $key => $label): $n = (int) ($byStatus[$key] ?? 0); ?>
                    <li>
                        <a href="<?= e(url('views/admin/orders.php?status=' . urlencode($key))) ?>">
                            <span class="sb-label"><span class="status status-<?= e(str_replace(' ', '-', $key)) ?>"><?= e($label) ?></span></span>
                            <span class="sb-track"><span class="sb-fill sb-<?= e(str_replace(' ', '-', $key)) ?>" style="width: <?= round($n / max(1, $stats['orders']) * 100) ?>%"></span></span>
                            <strong><?= $n ?></strong>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<!-- Recent orders ---------------------------------------------------------->
<section class="panel">
    <div class="panel-head"><h2>Recent orders</h2><a class="account-link" href="<?= e(url('views/admin/orders.php')) ?>">All orders</a></div>
    <?php if (!$stats['recent']): ?>
        <p class="muted">No orders yet.</p>
    <?php else: ?>
        <div class="dash-orders">
            <div class="dash-order dash-order-head"><span>Order</span><span>Customer</span><span>Date</span><span>Total</span><span>Status</span><span></span></div>
            <?php foreach ($stats['recent'] as $o): ?>
                <div class="dash-order">
                    <span data-label="Order"><strong>#<?= e($o['invoice_no']) ?></strong></span>
                    <span data-label="Customer"><?= e($o['customer_name'] ?? 'Deleted account') ?></span>
                    <span data-label="Date"><?= e(date('j M Y', strtotime($o['order_date']))) ?></span>
                    <span data-label="Total"><?= e(money($o['amt'])) ?></span>
                    <span><span class="status status-<?= e(str_replace(' ', '-', $o['order_status'])) ?>"><?= e(ucwords($o['order_status'])) ?></span></span>
                    <span><a class="account-link" href="<?= e(url('views/admin/order.php?order_id=' . (int) $o['order_id'])) ?>">Manage</a></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Top sellers + low stock ------------------------------------------------>
<div class="dash-row">
    <section class="panel">
        <div class="panel-head"><h2>Top-selling products</h2></div>
        <?php if (!$stats['top']): ?>
            <p class="muted">No sales yet.</p>
        <?php else: ?>
            <ol class="top-list">
                <?php foreach ($stats['top'] as $i => $t): ?>
                    <li>
                        <span class="top-rank"><?= $i + 1 ?></span>
                        <img src="<?= e(product_image_url($t['product_image'] ?? null)) ?>" alt="">
                        <a href="<?= e(url('views/admin/product.php?edit_id=' . (int) $t['product_id'])) ?>"><?= e($t['product_title']) ?></a>
                        <span class="top-units"><?= (int) $t['units'] ?> sold</span>
                        <strong><?= e(money($t['revenue'])) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Low stock <span class="muted">(<?= (int) LOW_STOCK_THRESHOLD ?> or fewer)</span></h2><a class="account-link" href="<?= e(url('views/admin/products.php')) ?>">All products</a></div>
        <?php if (!$lowStock): ?>
            <p class="muted">All products are well stocked.</p>
        <?php else: ?>
            <ul class="stock-list">
                <?php foreach (array_slice($lowStock, 0, 8) as $p): ?>
                    <li>
                        <img src="<?= e(product_image_url($p['product_image'])) ?>" alt="">
                        <span class="stock-name"><?= e($p['product_title']) ?><small class="<?= (int) $p['product_stock'] < 1 ? 'out' : 'low' ?>"><?= (int) $p['product_stock'] < 1 ? 'Out of stock' : (int) $p['product_stock'] . ' left' ?></small></span>
                        <form class="inline-form" action="<?= e(url('actions/update_stock_action.php')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                            <input type="number" name="product_stock" value="<?= (int) $p['product_stock'] ?>" min="0" class="qty-input" aria-label="New stock for <?= e($p['product_title']) ?>">
                            <button class="btn btn-sm btn-square">Restock</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
