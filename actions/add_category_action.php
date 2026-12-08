<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$name = clean($_POST['cat_name'] ?? '');
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    flash('error', 'Category name must be 2–100 characters.');
    redirect('views/admin/category.php');
}

$result = (new ProductController())->addCategory($name);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Category added.' : $result['error']);
redirect('views/admin/category.php');
