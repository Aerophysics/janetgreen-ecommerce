<?php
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
