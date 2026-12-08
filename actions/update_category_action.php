<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id   = positive_int($_POST['cat_id'] ?? null);
$name = clean($_POST['cat_name'] ?? '');
if (!$id) {
    flash('error', 'Invalid category id.');
    redirect('views/admin/category.php');
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    flash('error', 'Category name must be 2–100 characters.');
    redirect('views/admin/category.php?edit_id=' . $id);
}

$result = (new ProductController())->updateCategory($id, $name);
if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/admin/category.php?edit_id=' . $id);
}
flash('success', 'Category updated.');
redirect('views/admin/category.php');
