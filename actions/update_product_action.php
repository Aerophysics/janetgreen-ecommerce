<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/_product_input.php';
require_admin();
require_post();
verify_csrf();

$id = positive_int($_POST['product_id'] ?? null);
if (!$id) {
    flash('error', 'Invalid product id.');
    redirect('views/admin/products.php');
}

$controller = new ProductController();
$existing   = $controller->getProductById($id);
if (!$existing) {
    flash('error', 'Product not found.');
    redirect('views/admin/products.php');
}

[$data, $errors] = read_product_input($_POST);
if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('views/admin/product.php?edit_id=' . $id);
}

// New image uploaded? Otherwise keep the existing filename (taken from the DB, not a hidden field).
$upload = handle_image_upload('product_image', 'products');
if (!$upload['ok']) {
    flash('error', $upload['error']);
    redirect('views/admin/product.php?edit_id=' . $id);
}
$data['image'] = $upload['filename'] ?? $existing['product_image'];

$result = $controller->updateProduct($id, $data);
if (!$result['success']) {
    if ($upload['filename']) {
        delete_image($upload['filename'], 'products');
    }
    flash('error', $result['error']);
    redirect('views/admin/product.php?edit_id=' . $id);
}

if ($upload['filename'] && $existing['product_image'] !== $upload['filename']) {
    delete_image($existing['product_image'], 'products');
}

flash('success', 'Product "' . $data['title'] . '" updated.');
redirect('views/admin/products.php');
