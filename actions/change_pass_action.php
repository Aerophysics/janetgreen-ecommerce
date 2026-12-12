<?php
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
