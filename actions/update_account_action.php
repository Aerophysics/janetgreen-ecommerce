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

$cid = current_customer_id();
[$data, $errors] = validate_profile($_POST, false);

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('views/account/edit_account.php');
}

$controller = new CustomerController();
$controller->updateProfile($cid, $data);
$_SESSION['customer_name'] = $data['name'];

// Optional profile photo
$upload = handle_image_upload('customer_image', 'customers');
if (!$upload['ok']) {
    flash('error', 'Profile saved, but the photo was not: ' . $upload['error']);
    redirect('views/account/edit_account.php');
}
if ($upload['filename']) {
    delete_image($controller->updateImage($cid, $upload['filename']), 'customers');
}

flash('success', 'Your profile has been updated.');
redirect('views/account/my_account.php');
