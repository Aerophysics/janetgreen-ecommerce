<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();   // before any HTML

$ctl    = new ProductController();
$editId = positive_int($_GET['edit_id'] ?? null);
$editing = $editId ? $ctl->getMaterialById($editId) : null;   // ?edit_id=N pre-fills the form

$tx = [
    'key'     => 'material',
    'label'   => 'Material',
    'plural'  => 'Materials',
    'id'      => 'material_id',
    'name'    => 'material_name',
    'rows'    => $ctl->getAllMaterials(),
    'editing' => $editing,
];
$pageTitle = 'Manage Materials';

require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_taxonomy.php';
require __DIR__ . '/../layout/footer.php';
