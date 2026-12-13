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

// The sign-in page form has separate first / last name boxes; the database stores one name.
if (isset($_POST['first_name']) || isset($_POST['last_name'])) {
    $_POST['customer_name'] = clean_line(($_POST['first_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''));
}

[$data, $errors] = validate_profile($_POST, true);
if (($_POST['consent'] ?? '') !== '1') {
    $errors[] = 'Please accept the terms of sale and privacy policy.';
}

if ($errors) {
    set_old($_POST);
    flash('error', implode(' ', $errors));
    redirect('views/login.php#create-account');
}

$result = (new CustomerController())->register($data);

if (!$result['success']) {
    set_old($_POST);
    flash('error', $result['error']);
    redirect('views/login.php#create-account');
}

clear_old();
login_user($result['customer']);
(new CartController())->mergeGuestCart(guest_bag_key(), (int) $result['customer']['customer_id']);
flash('success', 'Welcome, ' . $result['customer']['customer_name'] . '! Your account has been created.');
redirect('views/account/my_account.php');
