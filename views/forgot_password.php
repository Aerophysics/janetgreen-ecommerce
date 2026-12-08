<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect('views/account/change_pass.php');
}
// Development only: when e-mail is switched off, show the reset link on screen so it can be tested.
$devLink = $_SESSION['dev_reset_link'] ?? null;
unset($_SESSION['dev_reset_link']);
$pageTitle = 'Forgot password';
require __DIR__ . '/layout/header.php';
?>

<div class="auth-split">
    <?php require __DIR__ . '/partials/auth_panel.php'; ?>

    <div class="auth-main">
        <form id="forgot-form" class="form auth-form" action="<?= e(url('actions/forgot_password_action.php')) ?>" method="POST" novalidate>
            <?= csrf_field() ?>
            <span class="eyebrow-dark">Account help</span>
            <h1 class="display"><?= fancy('Forgot password') ?></h1>
            <p class="muted">Enter the email address you registered with and we'll send you a link to choose a new password. The link works once and expires after 30 minutes.</p>

            <?php if ($devLink): ?>
                <div class="dev-note">
                    <strong>Development mode:</strong> e-mail is switched off (<code>MAIL_ENABLED</code> is false), so here is the link that would have been e-mailed:
                    <a href="<?= e($devLink) ?>"><?= e($devLink) ?></a>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="customer_email">Email</label>
                <input type="email" id="customer_email" name="customer_email" required maxlength="50" autocomplete="email" value="<?= old('customer_email') ?>" placeholder="you@example.com">
                <small class="error-msg" id="customer_email-error"></small>
            </div>

            <button type="submit" class="btn btn-lg btn-block">Send reset link</button>

            <div class="auth-switch">
                <span>Remembered it?</span>
                <a class="btn btn-outline btn-block" href="<?= e(url('views/login.php')) ?>">Back to sign in</a>
            </div>
        </form>
    </div>
</div>

<?php clear_old(); require __DIR__ . '/layout/footer.php'; ?>
