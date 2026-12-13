<?php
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
