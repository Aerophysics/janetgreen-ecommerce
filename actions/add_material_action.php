<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$name = clean($_POST['material_name'] ?? '');
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    flash('error', 'Material name must be 2–100 characters.');
    redirect('views/admin/material.php');
}

$result = (new ProductController())->addMaterial($name);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Material added.' : $result['error']);
redirect('views/admin/material.php');
