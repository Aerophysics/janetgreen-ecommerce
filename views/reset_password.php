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

$token = (string) ($_GET['token'] ?? '');
$reset = (new CustomerController())->checkResetToken($token);   // null = unknown, used or expired
$pageTitle = 'Choose a new password';
require __DIR__ . '/layout/header.php';
?>

<div class="auth-split">
    <?php require __DIR__ . '/partials/auth_panel.php'; ?>

    <div class="auth-main">
        <?php if (!$reset): ?>
            <div class="auth-form">
                <span class="eyebrow-dark">Account help</span>
                <h1 class="display"><?= fancy('Link expired') ?></h1>
                <p class="muted">This password reset link is invalid, has already been used, or has expired (links last 30 minutes).</p>
                <a class="btn btn-lg btn-block" href="<?= e(url('views/forgot_password.php')) ?>">Request a new link</a>
            </div>
        <?php else: ?>
            <form id="reset-form" class="form auth-form" action="<?= e(url('actions/reset_password_action.php')) ?>" method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <span class="eyebrow-dark">Account help</span>
                <h1 class="display"><?= fancy('New password') ?></h1>
                <p class="muted">Choose a new password for <strong><?= e($reset['customer_email']) ?></strong>.</p>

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

                <button type="submit" class="btn btn-lg btn-block">Save new password</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
