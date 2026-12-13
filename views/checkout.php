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
/**
 * One-page checkout: order summary, contact details, pickup, payment method, billing summary. The shop is pickup only.
 * Signed-in customers and guests both use it; guests also give an email for their receipt.
 */
require_once __DIR__ . '/../core/core.php';

$cid      = cart_customer_id();
$isGuest  = !is_logged_in();
$cartCtl  = new CartController();
$items    = $cartCtl->getCartItems(guest_bag_key(), $cid);
if (!$items) {
    flash('error', 'Your cart is empty.');
    redirect('views/cart.php');
}
$subtotal  = $cartCtl->getCartTotal(guest_bag_key(), $cid);
$customer  = $isGuest ? null : (new CustomerController())->getCustomer($cid);
if ($isGuest) {
    $_SESSION['redirect_after_login'] = url('views/checkout.php');   // "Sign in" returns here
}
$oldPay    = $_SESSION['old']['payment_channel'] ?? 'mobile_money';
$pageTitle = 'Checkout';

require __DIR__ . '/layout/header.php';
?>

<?php if ($isGuest): ?>
    <div class="co-guest">
        <div>
            <strong>Checking out as a guest</strong>
            <span>No account needed. We'll send your receipt to the email you enter below.</span>
        </div>
        <a class="btn btn-outline btn-square" href="<?= e(url('views/login.php')) ?>">Sign in instead</a>
    </div>
<?php endif; ?>

<form id="checkout-form" class="checkout" action="<?= e(url('actions/checkout_action.php')) ?>" method="POST" novalidate>
    <?= csrf_field() ?>

    <!-- Order summary --------------------------------------------------->
    <section class="co-section">
        <div class="co-table">
            <div class="co-row co-head">
                <span>Order Summary</span><span class="num">Quantity</span><span class="num">Price</span><span class="num">Total</span>
            </div>
            <?php foreach ($items as $it): ?>
                <div class="co-row co-item">
                    <span class="co-product">
                        <img src="<?= e(product_image_url($it['product_image'])) ?>" alt="">
                        <strong><?= e($it['product_title']) ?></strong>
                    </span>
                    <span class="num" data-label="Quantity"><?= (int) $it['qty'] ?></span>
                    <span class="num" data-label="Price"><?= e(money($it['product_price'])) ?></span>
                    <span class="num" data-label="Total"><?= e(money($it['line_total'])) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="co-items-total"><span>Items total</span><strong><?= e(money($subtotal)) ?></strong></div>
        </div>
        <a class="account-link" href="<?= e(url('views/cart.php')) ?>">← Edit shopping bag</a>
    </section>

    <!-- Contact details + pickup -------------------------------------->
    <section class="co-section co-two">
        <div>
            <h2 class="co-title">Your Details</h2>
            <div class="co-field">
                <label for="delivery_name">Full Name <span>*</span></label>
                <div>
                    <input type="text" id="delivery_name" name="delivery_name" required maxlength="100" placeholder="Full Name" value="<?= old('delivery_name', $customer['customer_name'] ?? '') ?>">
                    <small class="error-msg" id="delivery_name-error"></small>
                </div>
            </div>
            <?php if ($isGuest): ?>
            <div class="co-field">
                <label for="guest_email">Email <span>*</span></label>
                <div>
                    <input type="email" id="guest_email" name="guest_email" required maxlength="50" autocomplete="email" placeholder="For your receipt and order updates" value="<?= old('guest_email', $_SESSION['guest_email'] ?? '') ?>">
                    <small class="error-msg" id="guest_email-error"></small>
                </div>
            </div>
            <?php else: ?>
            <div class="co-field">
                <label>Email</label>
                <div><input type="email" value="<?= e($customer['customer_email']) ?>" readonly class="co-readonly" aria-label="Email (from your account)"></div>
            </div>
            <?php endif; ?>
            <div class="co-field">
                <label for="delivery_phone">Mobile Phone <span>*</span></label>
                <div>
                    <input id="delivery_phone" name="delivery_phone" type="tel" required maxlength="20" placeholder="e.g. 0241234567" inputmode="tel" value="<?= old('delivery_phone', clean_phone($customer['customer_contact'] ?? '')) ?>">
                    <small class="error-msg" id="delivery_phone-error"></small>
                </div>
            </div>

        </div>

        <div>
            <h2 class="co-title">Pickup</h2>
            <div class="co-method co-pickup">
                <span class="co-price">Free</span>
                <span class="co-name">Collect from our shop</span>
                <span class="co-time">Ready in 1 working day</span>
            </div>
            <p class="co-note">We don't deliver. Collect your order from our shop at <?= e(STORE_ADDRESS) ?>. We'll call you on the number above when it's ready. Bring your order number (shown after payment).</p>
        </div>
    </section>

    <!-- Payment + billing summary --------------------------------------->
    <section class="co-section co-two">
        <div>
            <div class="co-title-row"><h2 class="co-title">Payment</h2><span class="co-secure">Secure encrypted transaction</span></div>
            <p class="co-sub">Choose your preferred payment option</p>
            <div class="pay-tiles">
                <label class="pay-tile">
                    <input type="radio" name="payment_channel" value="mobile_money" <?= $oldPay !== 'card' ? 'checked' : '' ?>>
                    <span class="pay-logo momo">MoMo</span>
                    <span class="pay-name">Mobile Money</span>
                    <small>MTN · Telecel · AT</small>
                </label>
                <label class="pay-tile">
                    <input type="radio" name="payment_channel" value="card" <?= $oldPay === 'card' ? 'checked' : '' ?>>
                    <span class="pay-logo card"><b>VISA</b><i></i><i></i></span>
                    <span class="pay-name">Debit / Credit Card</span>
                    <small>Visa · Mastercard · Verve</small>
                </label>
            </div>
            <p class="co-note">You'll confirm the payment in a secure Paystack window. We never see or store your card details or MoMo PIN.</p>
        </div>

        <div>
            <h2 class="co-title">Billing Summary</h2>
            <div class="bill-row"><span>Items total</span><span><?= e(money($subtotal)) ?></span></div>
            <div class="bill-row"><span>Pickup</span><span>Free</span></div>
            <div class="bill-row bill-total"><span>Total For Your Order</span><span id="total-display"><?= e(money($subtotal)) ?></span></div>
            <button type="submit" class="btn btn-lg btn-block btn-square">Place order &amp; pay</button>
            <p class="co-note center">By placing your order you agree to our <a href="<?= e(url('views/policies.php#terms')) ?>">terms of sale</a>.</p>
        </div>
    </section>
</form>

<?php clear_old(); require __DIR__ . '/layout/footer.php'; ?>
