<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();   // before any HTML

$ctl    = new ProductController();
$editId = positive_int($_GET['edit_id'] ?? null);
$editing = $editId ? $ctl->getBrandById($editId) : null;   // ?edit_id=N pre-fills the form

$tx = [
    'key'     => 'brand',
    'label'   => 'Brand',
    'plural'  => 'Brands',
    'id'      => 'brand_id',
    'name'    => 'brand_name',
    'rows'    => $ctl->getAllBrands(),
    'editing' => $editing,
];
$pageTitle = 'Manage Brands';

require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_taxonomy.php';
require __DIR__ . '/../layout/footer.php';
