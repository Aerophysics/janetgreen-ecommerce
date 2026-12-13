<?php
/*
 * AI Declaration (Actions)
 * Your contribution: 70%
 *     I handled what each form does, the validation rules (real emails, Ghana phone numbers, no stray
 *     spaces) and guest checkout.
 *     Why I did this myself: these rules decide what customers and the owner can do on the site.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the request handling and validation code from my instructions.
 *     Why AI: to apply the same safe pattern (CSRF check, validation, redirect) to every form.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
require_once __DIR__ . '/../core/core.php';
require_login();
require_post();
verify_csrf();

$current = (string) ($_POST['current_pass'] ?? '');
$new     = (string) ($_POST['customer_pass'] ?? '');
$confirm = (string) ($_POST['confirm_pass'] ?? '');

if (!strong_password($new)) {
    flash('error', 'New ' . lcfirst(PASSWORD_RULE));
    redirect('views/account/change_pass.php');
}
if ($new !== $confirm) {
    flash('error', 'New passwords do not match.');
    redirect('views/account/change_pass.php');
}

$result = (new CustomerController())->changePassword(current_customer_id(), $current, $new);

if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/account/change_pass.php');
}

session_regenerate_id(true);
flash('success', 'Your password has been changed.');
redirect('views/account/my_account.php');
