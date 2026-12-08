<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$name = clean($_POST['brand_name'] ?? '');
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    flash('error', 'Brand name must be 2–100 characters.');
    redirect('views/admin/brand.php');
}

$result = (new ProductController())->addBrand($name);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Brand added.' : $result['error']);
redirect('views/admin/brand.php');
