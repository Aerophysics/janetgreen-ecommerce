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

$error = $_SESSION['payment_error'] ?? ['message' => 'Your payment could not be completed.', 'reference' => ''];
unset($_SESSION['payment_error']);
$pageTitle = 'Payment Failed';

require __DIR__ . '/layout/header.php';
?>

<div class="fail-banner card">
    <div class="cross">!</div>
    <h1>Payment not completed</h1>
    <p><?= e($error['message']) ?></p>
    <?php if (!empty($error['reference'])): ?>
        <p>Payment reference: <code><?= e($error['reference']) ?></code></p>
    <?php endif; ?>
    <p class="muted">Need help? Call <?= e(STORE_PHONE) ?> or email <!--email_off--><?= e(STORE_EMAIL) ?><!--/email_off-->.</p>
    <div class="cart-actions center">
        <a class="btn btn-outline" href="<?= e(url('views/cart.php')) ?>">Back to cart</a>
        <a class="btn" href="<?= e(url('views/checkout.php')) ?>">Try again</a>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
