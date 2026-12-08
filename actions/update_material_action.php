<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id   = positive_int($_POST['material_id'] ?? null);
$name = clean($_POST['material_name'] ?? '');
if (!$id) {
    flash('error', 'Invalid material id.');
    redirect('views/admin/material.php');
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    flash('error', 'Material name must be 2–100 characters.');
    redirect('views/admin/material.php?edit_id=' . $id);
}

$result = (new ProductController())->updateMaterial($id, $name);
if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/admin/material.php?edit_id=' . $id);
}
flash('success', 'Material updated.');
redirect('views/admin/material.php');
