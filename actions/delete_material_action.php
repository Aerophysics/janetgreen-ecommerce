<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id = positive_int($_POST['material_id'] ?? null);
if (!$id) {
    flash('error', 'Invalid material id.');
    redirect('views/admin/material.php');
}

$result = (new ProductController())->deleteMaterial($id);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Material deleted.' : $result['error']);
redirect('views/admin/material.php');
