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
