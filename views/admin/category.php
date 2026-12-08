<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();   // before any HTML

$ctl    = new ProductController();
$editId = positive_int($_GET['edit_id'] ?? null);
$editing = $editId ? $ctl->getCategoryById($editId) : null;   // ?edit_id=N pre-fills the form

$tx = [
    'key'     => 'category',
    'label'   => 'Category',
    'plural'  => 'Categories',
    'id'      => 'cat_id',
    'name'    => 'cat_name',
    'rows'    => $ctl->getAllCategories(),
    'editing' => $editing,
];
$pageTitle = 'Manage Categories';

require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_taxonomy.php';
require __DIR__ . '/../layout/footer.php';
