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

// Extra angles: ticked photos are removed, new ones added (up to the limit in total).
$removeIds = array_map('strval', (array) ($_POST['remove_images'] ?? []));
$current   = $controller->getProductImages($id);
$keeping   = count(array_filter($current, fn($img) => !in_array((string) $img['image_id'], $removeIds, true)));
$extras    = handle_image_uploads('gallery', 'products', max(0, ProductController::MAX_EXTRA_IMAGES - $keeping));
if (!$extras['ok']) {
    if ($upload['filename']) {
        delete_image($upload['filename'], 'products');
    }
    flash('error', $extras['error']);
    redirect('views/admin/product.php?edit_id=' . $id);
}

$result = $controller->updateProduct($id, $data);
if (!$result['success']) {
    foreach (array_merge([$upload['filename']], $extras['filenames']) as $f) {
        delete_image($f, 'products');
    }
    flash('error', $result['error']);
    redirect('views/admin/product.php?edit_id=' . $id);
}

if ($upload['filename'] && $existing['product_image'] !== $upload['filename']) {
    delete_image($existing['product_image'], 'products');
}

foreach ($controller->removeProductImages($id, $removeIds) as $f) {
    delete_image($f, 'products');
}
$controller->addProductImages($id, $extras['filenames']);

flash('success', 'Product "' . $data['title'] . '" updated.');
redirect('views/admin/products.php');
