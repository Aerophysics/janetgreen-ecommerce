<?php
require_once __DIR__ . '/../../core/core.php';
require_login();
$pageTitle = 'Delete Account';
require __DIR__ . '/../layout/header.php';
?>

<div class="auth-wrap">
    <form id="delete-form" class="card form auth-card danger-zone" action="<?= e(url('actions/delete_account_action.php')) ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <h1>Delete my account</h1>
        <p>This permanently deletes your profile, saved details and cart. <strong>This cannot be undone.</strong></p>
        <p class="muted small">Records of past orders are kept without your name (for tax and accounting) as explained in our <a href="<?= e(url('views/policies.php#privacy')) ?>">privacy policy</a>.</p>

        <div class="field">
            <label for="customer_pass">Enter your password to confirm</label>
            <input type="password" id="customer_pass" name="customer_pass" required autocomplete="current-password">
        </div>
        <label class="check"><input type="checkbox" name="confirm" value="yes" required> I understand my account will be permanently deleted.</label>

        <div class="cart-actions">
            <a class="btn btn-outline" href="<?= e(url('views/account/my_account.php')) ?>">Keep my account</a>
            <span class="spacer"></span>
            <button type="submit" class="btn btn-danger">Delete account</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
