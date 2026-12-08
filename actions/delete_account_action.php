<?php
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
