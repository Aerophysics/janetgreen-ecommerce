<?php
require_once __DIR__ . '/../../core/core.php';
require_login();
$pageTitle = 'Change Password';
require __DIR__ . '/../layout/header.php';
?>

<div class="auth-wrap">
    <form id="password-form" class="card form auth-card" action="<?= e(url('actions/change_pass_action.php')) ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <h1>Change password</h1>

        <div class="field">
            <label for="current_pass">Current password</label>
            <input type="password" id="current_pass" name="current_pass" required autocomplete="current-password">
            <small class="error-msg" id="current_pass-error"></small>
        </div>
        <div class="field">
            <label for="customer_pass">New password</label>
            <input type="password" id="customer_pass" name="customer_pass" required minlength="8" maxlength="72" autocomplete="new-password">
            <small class="hint">At least 8 characters, with an uppercase and lowercase letter, a number and a special character (e.g. ! @ # $).</small>
            <small class="error-msg" id="customer_pass-error"></small>
        </div>
        <div class="field">
            <label for="confirm_pass">Confirm new password</label>
            <input type="password" id="confirm_pass" name="confirm_pass" required autocomplete="new-password">
            <small class="error-msg" id="confirm_pass-error"></small>
        </div>

        <div class="cart-actions">
            <a class="btn btn-outline" href="<?= e(url('views/account/my_account.php')) ?>">Cancel</a>
            <span class="spacer"></span>
            <button type="submit" class="btn">Update password</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
