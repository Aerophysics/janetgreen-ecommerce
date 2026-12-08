<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id = positive_int($_POST['brand_id'] ?? null);
if (!$id) {
    flash('error', 'Invalid brand id.');
    redirect('views/admin/brand.php');
}

$result = (new ProductController())->deleteBrand($id);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Brand deleted.' : $result['error']);
redirect('views/admin/brand.php');
