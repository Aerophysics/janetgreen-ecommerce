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
require_post();
verify_csrf();

$email = clean_email($_POST['customer_email'] ?? '');
$pass  = (string) ($_POST['customer_pass'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50 || $pass === '') {
    set_old(['customer_email' => $email]);
    flash('error', 'Please enter a valid email and password.');
    redirect('views/login.php');
}

$result = (new CustomerController())->login($email, $pass, get_ip());

if (!$result['success']) {
    set_old(['customer_email' => $email]);
    flash('error', $result['error']);
    redirect('views/login.php');
}

clear_old();
login_user($result['customer']);
(new CartController())->mergeGuestCart(guest_bag_key(), (int) $result['customer']['customer_id']);
flash('success', 'Welcome back, ' . $result['customer']['customer_name'] . '!');

// Return to the page that required login (same-site paths only), or a sensible default.
$next = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);
if ($next !== '' && $next[0] === '/' && strpos($next, '//') !== 0) {
    header('Location: ' . $next);
    exit;
}
redirect(is_admin() ? 'views/admin/dashboard.php' : 'index.php');
