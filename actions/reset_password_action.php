<?php
require_once __DIR__ . '/../core/core.php';
require_post();
verify_csrf();

$token   = (string) ($_POST['token'] ?? '');
$new     = (string) ($_POST['customer_pass'] ?? '');
$confirm = (string) ($_POST['confirm_pass'] ?? '');
$back    = 'views/reset_password.php?token=' . urlencode($token);

if (!strong_password($new)) {
    flash('error', PASSWORD_RULE);
    redirect($back);
}
if ($new !== $confirm) {
    flash('error', 'Passwords do not match.');
    redirect($back);
}

$result = (new CustomerController())->resetPassword($token, $new);
if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/forgot_password.php');
}

flash('success', 'Your password has been changed. You can now sign in with your new password.');
redirect('views/login.php');
