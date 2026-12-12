<?php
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
