<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id = positive_int($_POST['cat_id'] ?? null);
if (!$id) {
    flash('error', 'Invalid category id.');
    redirect('views/admin/category.php');
}

$result = (new ProductController())->deleteCategory($id);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Category deleted.' : $result['error']);
redirect('views/admin/category.php');
