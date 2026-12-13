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

if (($_POST['confirm'] ?? '') !== 'yes') {
    flash('error', 'Please tick the box to confirm you want to delete your account.');
    redirect('views/account/delete_account.php');
}

$result = (new CustomerController())->deleteAccount(current_customer_id(), (string) ($_POST['customer_pass'] ?? ''));

if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/account/delete_account.php');
}

delete_image($result['image'] ?? null, 'customers');

// Destroy the session completely, then start a fresh one for the message.
$_SESSION = [];
session_destroy();
session_start();
session_regenerate_id(true);
flash('success', 'Your account has been deleted. Your past order records are kept anonymously for accounting.');
redirect('views/login.php');
