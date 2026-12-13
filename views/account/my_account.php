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

$cid       = current_customer_id();
$customer  = (new CustomerController())->getCustomer($cid);
if (!$customer) { // account removed in another session
    redirect('logout.php');
}
$orders    = (new OrderController())->getOrdersByCustomer($cid);
$avatar    = customer_image_url($customer['customer_image']);
$firstName = explode(' ', $customer['customer_name'])[0];

// Summary figures for the tiles
$spent  = 0.0;
$active = 0;
foreach ($orders as $o) {
    if ($o['order_status'] !== 'cancelled') {
        $spent += (float) $o['amt'];
    }
    if (in_array($o['order_status'], ['paid', 'processing', 'ready for pickup'], true)) {
        $active++;
    }
}
$pageTitle = 'My Account';

require __DIR__ . '/../layout/header.php';
?>

<section class="acc-head">
    <div>
        <span class="eyebrow-dark">My Account</span>
        <h1 class="display"><?= fancy('Welcome back, ' . $firstName) ?></h1>
        <p class="muted">Member since <?= e(date('F Y', strtotime($customer['created_at']))) ?><?= (int) $customer['user_role'] === 1 ? ' · Administrator' : '' ?></p>
    </div>
    <a class="btn btn-outline btn-square" href="<?= e(url('views/all_products.php')) ?>">Continue shopping</a>
</section>

<div class="acc-layout">
    <div class="acc-main">
        <!-- Overview tiles -------------------------------------------------->
        <section class="acc-stats" id="overview">
            <div><span>Orders placed</span><strong><?= count($orders) ?></strong></div>
            <div><span>Total spent</span><strong><?= e(money($spent)) ?></strong></div>
            <div><span>In progress</span><strong><?= (int) $active ?></strong></div>
            <div><span>Member since</span><strong><?= e(date('M Y', strtotime($customer['created_at']))) ?></strong></div>
        </section>

        <!-- Orders ---------------------------------------------------------->
        <section class="acc-card" id="orders">
            <div class="acc-card-head">
                <h2>My Orders</h2>
                <?php if ($orders): ?><span class="muted"><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?></span><?php endif; ?>
            </div>
            <?php if (!$orders): ?>
                <div class="acc-empty">
                    <p>You haven't placed any orders yet.</p>
                    <a class="btn btn-square" href="<?= e(url('views/all_products.php')) ?>">Start shopping</a>
                </div>
            <?php else: ?>
                <div class="acc-orders">
                    <div class="acc-order acc-order-head">
                        <span>Order</span><span>Date</span><span>Items</span><span>Total</span><span>Status</span><span></span>
                    </div>
                    <?php foreach ($orders as $o): ?>
                        <div class="acc-order">
                            <span data-label="Order"><strong>#<?= e($o['invoice_no']) ?></strong></span>
                            <span data-label="Date"><?= e(date('j M Y', strtotime($o['order_date']))) ?></span>
                            <span data-label="Items"><?= (int) $o['item_count'] ?></span>
                            <span data-label="Total"><?= e(money($o['amt'])) ?></span>
                            <span><span class="status status-<?= e(str_replace(' ', '-', $o['order_status'])) ?>"><?= e(ucwords($o['order_status'])) ?></span></span>
                            <span><a class="account-link" href="<?= e(url('views/account/order.php?order_id=' . (int) $o['order_id'])) ?>">View order</a></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Profile + security --------------------------------------------->
        <div class="acc-two">
            <section class="acc-card" id="profile">
                <div class="acc-card-head">
                    <h2>Profile Details</h2>
                    <a class="account-link" href="<?= e(url('views/account/edit_account.php')) ?>">Edit</a>
                </div>
                <div class="acc-profile">
                    <?php if ($avatar): ?>
                        <img class="avatar" src="<?= e($avatar) ?>" alt="">
                    <?php else: ?>
                        <div class="avatar avatar-initial"><?= e(mb_strtoupper(mb_substr($customer['customer_name'], 0, 1))) ?></div>
                    <?php endif; ?>
                    <dl>
                        <dt>Name</dt><dd><?= e($customer['customer_name']) ?></dd>
                        <dt>Email</dt><dd><?= e($customer['customer_email']) ?></dd>
                        <dt>Mobile</dt><dd><?= e($customer['customer_contact']) ?></dd>
                        <dt>Location</dt><dd><?= e($customer['customer_city']) ?>, <?= e($customer['customer_country']) ?></dd>
                        <dt>Address</dt><dd><?= $customer['customer_address'] ? e($customer['customer_address']) : '<span class="muted">Not added yet</span>' ?></dd>
                    </dl>
                </div>
            </section>

            <section class="acc-card">
                <div class="acc-card-head"><h2>Sign-in &amp; Security</h2></div>
                <dl class="acc-security">
                    <dt>Email</dt><dd><?= e($customer['customer_email']) ?></dd>
                    <dt>Password</dt><dd>••••••••</dd>
                </dl>
                <a class="btn btn-outline btn-block btn-square" href="<?= e(url('views/account/change_pass.php')) ?>">Change password</a>
                <p class="acc-note">Your password is stored securely and can't be seen by anyone at Janet Green. Payments are handled by Paystack — we never store card or MoMo details.</p>
                <div class="acc-danger">
                    <a href="<?= e(url('views/account/delete_account.php')) ?>">Delete my account</a>
                </div>
            </section>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
