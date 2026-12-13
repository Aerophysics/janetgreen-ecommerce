<?php
/*
 * AI Declaration (Admin views)
 * Your contribution: 75%
 *     I handled what the owner needs to manage (products, stock, categories, materials, orders,
 *     customers), the admin workflow, and testing it with real data.
 *     Why I did this myself: these screens follow the functionalities agreed and signed with the
 *     owner.
 * AI contribution: 25% (Claude by Anthropic, through Claude Code)
 *     AI drafted the admin table and form templates from my instructions.
 *     Why AI: the tables and forms are repetitive, so AI drafted them from my list of fields.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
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
