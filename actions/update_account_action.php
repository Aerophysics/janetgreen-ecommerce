<?php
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
