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
/** Shopping bag: items on the left, order summary on the right. */
require_once __DIR__ . '/../core/core.php';

$cartCtl   = new CartController();
$items     = $cartCtl->getCartItems(guest_bag_key(), cart_customer_id());
$subtotal  = $cartCtl->getCartTotal(guest_bag_key(), cart_customer_id());
$count     = $cartCtl->getCartCount(guest_bag_key(), cart_customer_id());
$problems  = $cartCtl->stockProblems(guest_bag_key(), cart_customer_id());
$pageTitle = 'Shopping Bag';

require __DIR__ . '/layout/header.php';
?>

<section class="bag-head">
    <h1 class="display"><?= fancy('Shopping Bag') ?></h1>
    <?php if ($items): ?>
        <span class="muted"><?= (int) $count ?> item<?= $count === 1 ? '' : 's' ?></span>
        <a class="bag-continue" href="<?= e(url('views/all_products.php')) ?>">← Continue shopping</a>
    <?php endif; ?>
</section>

<?php if (!$items): ?>
    <div class="bag-empty">
        <svg viewBox="0 0 24 24" width="54" height="54" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M5 8.5h14l-1 12.5H6z"/><path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/></svg>
        <h2>Your bag is empty</h2>
        <p class="muted">Find everyday essentials for your home — from pegs and brooms to cutlery and plates.</p>
        <div class="bag-empty-actions">
            <a class="btn btn-square" href="<?= e(url('views/new_arrivals.php')) ?>">Shop new arrivals</a>
            <a class="btn btn-outline btn-square" href="<?= e(url('views/all_products.php')) ?>">Shop all products</a>
        </div>
    </div>
<?php else: ?>

<?php if ($problems): ?>
    <div class="alert alert-error"><?= e(implode(' ', $problems)) ?> Please adjust the quantities before checkout.</div>
<?php endif; ?>

<div class="bag-layout">
    <div>
        <!-- One form updates all quantities (qty[] + update[]); each Remove button posts its own small form below. -->
        <form id="cart-form" action="<?= e(url('actions/update_qty_action.php')) ?>" method="POST">
            <?= csrf_field() ?>
            <div class="bag-row bag-row-head">
                <span>Item</span><span>Price</span><span>Quantity</span><span class="num">Total</span><span><span class="sr-only">Remove</span></span>
            </div>
            <?php foreach ($items as $it):
                $stock = (int) $it['product_stock'];
                $pid   = (int) $it['p_id']; ?>
                <div class="bag-row">
                    <div class="bag-item">
                        <a href="<?= e(url('views/single_product.php?pro_id=' . $pid)) ?>" class="bag-img">
                            <img src="<?= e(product_image_url($it['product_image'])) ?>" alt="<?= e($it['product_title']) ?>">
                        </a>
                        <div>
                            <a class="bag-title" href="<?= e(url('views/single_product.php?pro_id=' . $pid)) ?>"><?= e($it['product_title']) ?></a>
                            <p class="bag-meta">
                                <?php if (!empty($it['material_name'])): ?>Material: <?= e($it['material_name']) ?><br><?php endif; ?>
                                <?php if (!empty($it['cat_name'])): ?>Category: <?= e($it['cat_name']) ?><?php endif; ?>
                            </p>
                            <p class="bag-stock <?= $stock < 1 ? 'out' : ($stock <= 5 ? 'low' : 'in') ?>">
                                <?= $stock < 1 ? 'Out of stock' : ($stock <= 5 ? "Only $stock left" : 'In stock') ?>
                            </p>
                        </div>
                    </div>
                    <span class="bag-price" data-label="Price"><?= e(money($it['product_price'])) ?></span>
                    <span class="bag-qty" data-label="Quantity">
                        <input type="hidden" name="update[]" value="<?= $pid ?>">
                        <span class="qty-stepper" data-max="<?= max(1, $stock) ?>" data-autosubmit data-remove-form="remove-one-<?= $pid ?>" data-title="<?= e($it['product_title']) ?>">
                            <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
                            <input type="number" name="qty[]" value="<?= (int) $it['qty'] ?>" min="0" max="<?= max(1, $stock) ?>" aria-label="Quantity for <?= e($it['product_title']) ?>">
                            <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                        </span>
                    </span>
                    <span class="bag-total num" data-label="Total"><?= e(money($it['line_total'])) ?></span>
                    <span class="bag-remove-cell">
                        <button type="submit" form="remove-one-<?= $pid ?>" class="bag-remove" data-confirm-remove data-title="<?= e($it['product_title']) ?>"
                                aria-label="Remove <?= e($it['product_title']) ?> from your bag" title="Remove">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                            <span>Remove</span>
                        </button>
                    </span>
                </div>
            <?php endforeach; ?>
            <noscript><div class="bag-actions"><button type="submit" class="btn btn-outline btn-square">Save quantities</button></div></noscript>
        </form>
        <?php foreach ($items as $it): ?>
            <form id="remove-one-<?= (int) $it['p_id'] ?>" action="<?= e(url('actions/remove_from_cart_action.php')) ?>" method="POST" hidden>
                <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $it['p_id'] ?>">
            </form>
        <?php endforeach; ?>
    </div>

    <aside class="bag-summary">
        <h2>Order Summary</h2>
        <div class="bill-row"><span>Subtotal (<?= (int) $count ?> item<?= $count === 1 ? '' : 's' ?>)</span><span><?= e(money($subtotal)) ?></span></div>
        <div class="bill-row"><span>Pickup</span><span class="muted">Free</span></div>
        <div class="bill-row bill-total"><span>Estimated Total</span><span><?= e(money($subtotal)) ?></span></div>
        <?php if ($problems): ?>
            <button class="btn btn-lg btn-block btn-square" disabled>Checkout</button>
        <?php else: ?>
            <a class="btn btn-lg btn-block btn-square" href="<?= e(url('views/checkout.php')) ?>">Checkout</a>
        <?php endif; ?>
        <ul class="bag-perks">
            <li>Pay securely with Mobile Money or card</li>
            <li>Free pickup from our shop in Accra</li>
        </ul>
        <div class="pay-badges bag-badges" aria-label="Accepted payments">
            <span>MTN MoMo</span><span>Telecel Cash</span><span>AT Money</span><span>Visa</span><span>Mastercard</span>
        </div>
    </aside>
</div>

<!-- "Remove this item?" pop-up (used by the bin buttons and when a quantity is set to 0) -->
<dialog class="confirm-dialog" id="remove-dialog" aria-labelledby="remove-dialog-title">
    <form method="dialog">
        <h2 id="remove-dialog-title">Remove this item?</h2>
        <p>Do you want to remove <strong data-dialog-item>this item</strong> from your shopping bag?</p>
        <div class="confirm-actions">
            <button value="cancel" class="btn btn-outline btn-square">Keep it</button>
            <button value="confirm" class="btn btn-square btn-danger">Yes, remove</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
