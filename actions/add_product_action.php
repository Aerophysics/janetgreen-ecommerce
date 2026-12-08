<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/_product_input.php';
require_admin();
require_post();
verify_csrf();

[$data, $errors] = read_product_input($_POST);
if ($errors) {
    set_old($_POST);
    flash('error', implode(' ', $errors));
    redirect('views/admin/product.php');
}

$upload = handle_image_upload('product_image', 'products');
if (!$upload['ok']) {
    set_old($_POST);
    flash('error', $upload['error']);
    redirect('views/admin/product.php');
}
$data['image'] = $upload['filename'];

$result = (new ProductController())->addProduct($data);
if (!$result['success']) {
    delete_image($data['image'], 'products');
    set_old($_POST);
    flash('error', $result['error']);
    redirect('views/admin/product.php');
}

clear_old();
flash('success', 'Product "' . $data['title'] . '" added.');
redirect('views/admin/products.php');
