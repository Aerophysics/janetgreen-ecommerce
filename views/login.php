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
/** Sign in (left) and Create account (right) on one page. */
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect('index.php');
}

// Old input after a failed submit belongs to whichever form was sent.
$old      = $_SESSION['old'] ?? [];
$fromReg  = ($old['form'] ?? '') === 'register';
$reg      = function (string $k, string $d = '') use ($old, $fromReg) { return e($fromReg ? ($old[$k] ?? $d) : $d); };
$signin   = function (string $k) use ($old, $fromReg) { return e(!$fromReg ? ($old[$k] ?? '') : ''); };
$countries = ['Ghana', 'Nigeria', 'Togo', "Côte d'Ivoire", 'Burkina Faso', 'Benin', 'Other'];
$country   = $fromReg ? ($old['customer_country'] ?? 'Ghana') : 'Ghana';

$pageTitle = 'Sign in or create an account';
require __DIR__ . '/layout/header.php';
?>

<div class="account-split">
    <!-- Sign in ----------------------------------------------------------->
    <section class="account-col">
        <h1 class="account-title">Sign In To Your Account</h1>
        <form id="login-form" class="form" action="<?= e(url('actions/login_action.php')) ?>" method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="fl-field">
                <input type="email" id="customer_email" name="customer_email" placeholder=" " required maxlength="50" autocomplete="email" value="<?= $signin('customer_email') ?>">
                <label for="customer_email">Email Address</label>
                <small class="error-msg" id="customer_email-error"></small>
            </div>
            <div class="fl-field">
                <input type="password" id="customer_pass" name="customer_pass" placeholder=" " required autocomplete="current-password">
                <label for="customer_pass">Password</label>
                <button type="button" class="fl-show" data-show-pass="customer_pass">Show</button>
                <small class="error-msg" id="customer_pass-error"></small>
            </div>
            <div class="account-row">
                <span></span>
                <a class="account-link" href="<?= e(url('views/forgot_password.php')) ?>">Forgot Password</a>
            </div>
            <button type="submit" class="btn btn-lg btn-block btn-square">Sign In</button>
        </form>
    </section>

    <!-- Create account ---------------------------------------------------->
    <section class="account-col" id="create-account">
        <h2 class="account-title">Create An Account</h2>
        <form id="signup-form" class="form" action="<?= e(url('actions/register_action.php')) ?>" method="POST" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="register">
            <div class="fl-row">
                <div class="fl-field">
                    <input type="text" id="first_name" name="first_name" placeholder=" " required maxlength="50" autocomplete="given-name" value="<?= $reg('first_name') ?>">
                    <label for="first_name">First Name</label>
                    <small class="error-msg" id="first_name-error"></small>
                </div>
                <div class="fl-field">
                    <input type="text" id="last_name" name="last_name" placeholder=" " required maxlength="50" autocomplete="family-name" value="<?= $reg('last_name') ?>">
                    <label for="last_name">Last Name</label>
                    <small class="error-msg" id="last_name-error"></small>
                </div>
            </div>
            <div class="fl-field">
                <input type="email" id="reg_email" name="customer_email" placeholder=" " required maxlength="50" autocomplete="email" value="<?= $reg('customer_email') ?>">
                <label for="reg_email">Email Address</label>
                <small class="error-msg" id="reg_email-error"></small>
            </div>
            <div class="fl-field">
                <input type="password" id="reg_pass" name="customer_pass" placeholder=" " required minlength="8" maxlength="72" autocomplete="new-password">
                <label for="reg_pass">Password</label>
                <button type="button" class="fl-show" data-show-pass="reg_pass">Show</button>
                <small class="error-msg" id="reg_pass-error"></small>
            </div>
            <ul class="pass-rules" data-pass-rules="reg_pass">
                <li data-rule="len">At least 8 characters</li>
                <li data-rule="case">An uppercase and a lowercase letter</li>
                <li data-rule="num">At least one number</li>
                <li data-rule="sym">At least one special character (e.g. ! @ # $)</li>
            </ul>
            <div class="fl-field">
                <input type="tel" id="customer_contact" name="customer_contact" placeholder=" " required maxlength="20" autocomplete="tel" value="<?= $reg('customer_contact') ?>">
                <label for="customer_contact">Mobile Number</label>
                <small class="error-msg" id="customer_contact-error"></small>
            </div>
            <div class="fl-row">
                <div class="fl-field">
                    <input type="text" id="customer_city" name="customer_city" placeholder=" " required maxlength="30" autocomplete="address-level2" value="<?= $reg('customer_city') ?>">
                    <label for="customer_city">City / Town</label>
                    <small class="error-msg" id="customer_city-error"></small>
                </div>
                <div class="fl-field fl-select">
                    <select id="customer_country" name="customer_country" required>
                        <?php foreach ($countries as $c): ?>
                            <option value="<?= e($c) ?>" <?= $country === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="customer_country">Country</label>
                </div>
            </div>
            <label class="check consent">
                <input type="checkbox" id="consent" name="consent" value="1" required>
                <span>By creating an account, you agree to our <a href="<?= e(url('views/policies.php#terms')) ?>" target="_blank">terms of sale</a> and <a href="<?= e(url('views/policies.php#privacy')) ?>" target="_blank">privacy policy</a>. We only use your details to process your orders and never sell them.</span>
            </label>
            <small class="error-msg" id="consent-error"></small>
            <button type="submit" class="btn btn-lg btn-block btn-square">Create Account</button>
        </form>
    </section>
</div>

<?php clear_old(); require __DIR__ . '/layout/footer.php'; ?>
