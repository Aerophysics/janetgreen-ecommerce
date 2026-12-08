<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id   = positive_int($_POST['brand_id'] ?? null);
$name = clean($_POST['brand_name'] ?? '');
if (!$id) {
    flash('error', 'Invalid brand id.');
    redirect('views/admin/brand.php');
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    flash('error', 'Brand name must be 2–100 characters.');
    redirect('views/admin/brand.php?edit_id=' . $id);
}

$result = (new ProductController())->updateBrand($id, $name);
if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/admin/brand.php?edit_id=' . $id);
}
flash('success', 'Brand updated.');
redirect('views/admin/brand.php');
