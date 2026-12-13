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
