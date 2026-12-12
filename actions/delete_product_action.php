<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id = positive_int($_POST['product_id'] ?? null);
if (!$id) {
    flash('error', 'Invalid product id.');
    redirect('views/admin/products.php');
}

$result = (new ProductController())->deleteProduct($id);
if ($result['success']) {
    delete_image($result['image'] ?? null, 'products');
    foreach ($result['extra_images'] ?? [] as $f) {
        delete_image($f, 'products');
    }
}
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Product deleted.' : $result['error']);
redirect('views/admin/products.php');
