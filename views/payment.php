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

$checkout = $_SESSION['checkout'] ?? null;
$cid      = cart_customer_id();          // signed-in customer or guest record
if (!$checkout || $cid === null) {
    redirect('views/checkout.php');
}

$cartCtl = new CartController();
$items   = $cartCtl->getCartItems(guest_bag_key(), $cid);
if (!$items) {
    unset($_SESSION['checkout']);
    redirect('views/cart.php');
}

// If the cart changed after checkout, the fixed amount no longer matches.
$currentMinor = (int) round(($cartCtl->getCartTotal(guest_bag_key(), $cid) + (float) $checkout['fee']) * 100);
$cartChanged  = $currentMinor !== (int) $checkout['amount_minor'];
$pageTitle    = 'Payment';

require __DIR__ . '/layout/header.php';
?>

<ol class="steps"><li class="done">Cart</li><li class="done">Details</li><li class="on">Payment</li><li>Done</li></ol>
<h1 class="page-title">Payment</h1>

<?php if ($cartChanged): ?>
    <div class="alert alert-error">Your cart has changed since checkout. <a href="<?= e(url('views/checkout.php')) ?>">Please confirm your order again</a>.</div>
<?php else: ?>

<div class="cart-layout">
    <div class="card">
        <h3>Order summary</h3>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr><td><?= e($it['product_title']) ?></td><td class="num"><?= (int) $it['qty'] ?></td>
                    <td class="num"><?= e(money($it['product_price'])) ?></td><td class="num"><?= e(money($it['line_total'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="num">Subtotal</td><td class="num"><?= e(money($checkout['subtotal'])) ?></td></tr>
                <tr><td colspan="3" class="num">Pickup</td><td class="num"><?= e(money($checkout['fee'])) ?></td></tr>
                <tr class="grand"><td colspan="3" class="num">Total</td><td class="num"><?= e(money($checkout['total'])) ?></td></tr>
            </tfoot>
        </table>
        </div>
        <p class="small muted"><strong>Pickup by:</strong>
            <?= e($checkout['name']) ?>, <?= e($checkout['phone']) ?> — <?= e($checkout['address']) ?>
            · <a href="<?= e(url('views/checkout.php')) ?>">change</a></p>
    </div>

    <aside class="card summary pay-box">
        <h3>Choose how to pay</h3>
        <p class="pay-amount"><?= e(money($checkout['total'])) ?></p>

        <button type="button" class="btn btn-lg btn-block btn-momo" onclick="payWithPaystack(['mobile_money'])">
            📱 Pay with Mobile Money
        </button>
        <small class="muted center block">MTN MoMo · Telecel Cash · AirtelTigo Money</small>

        <button type="button" class="btn btn-lg btn-block btn-card" onclick="payWithPaystack(['card'])">
            💳 Pay with Card
        </button>
        <small class="muted center block">Visa · Mastercard · Verve</small>

        <p class="small muted center secure">🔒 Payments are processed by Paystack. We never see or store your card or MoMo PIN.</p>
        <p class="small muted center">Ref: <code><?= e($checkout['reference']) ?></code></p>
    </aside>
</div>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
function payWithPaystack(channels) {
    if (typeof PaystackPop === 'undefined') {
        alert('Could not load Paystack. Please check your internet connection and try again.');
        return;
    }
    var handler = PaystackPop.setup({
        key: <?= json_encode(PAYSTACK_PUBLIC_KEY) ?>,
        email: <?= json_encode($checkout['email'] ?? ($_SESSION['customer_email'] ?? '')) ?>,
        amount: <?= (int) $checkout['amount_minor'] ?>,   // pesewas (GHS × 100)
        currency: <?= json_encode(APP_CURRENCY) ?>,
        ref: <?= json_encode($checkout['reference']) ?>,     // generated on the server
        channels: channels,
        metadata: { custom_fields: [{ display_name: 'Customer', variable_name: 'customer', value: <?= json_encode($checkout['name']) ?> }] },
        callback: function (response) {
            // Server verifies this reference with Paystack before saving anything.
            window.location = <?= json_encode(url('actions/process_payment_action.php?reference=')) ?> + encodeURIComponent(response.reference);
        },
        onClose: function () { /* customer closed the popup — nothing charged */ }
    });
    handler.openIframe();
}
// Open the Paystack window straight away with the method chosen at checkout.
window.addEventListener('load', function () {
    setTimeout(function () { payWithPaystack([<?= json_encode($checkout['channel'] ?? 'mobile_money') ?>]); }, 400);
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
