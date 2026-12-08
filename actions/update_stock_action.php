<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id    = positive_int($_POST['product_id'] ?? null);
$stock = filter_var($_POST['product_stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

if (!$id || $stock === false) {
    flash('error', 'Enter a valid stock quantity (0 or more).');
    redirect_back('views/admin/products.php');
}

$result = (new ProductController())->updateStock($id, (int) $stock);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Stock updated.' : $result['error']);
redirect_back('views/admin/products.php');
