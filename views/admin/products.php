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
require_admin();

$search    = mb_substr(clean($_GET['q'] ?? ''), 0, 100);
$products  = (new ProductController())->getAllProductsAdmin($search);
$pageTitle = 'Manage Products';

require __DIR__ . '/../layout/header.php';
?>

<div class="toolbar">
    <div>
        <h1 class="page-title">Products</h1>
        <p class="muted"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></p>
    </div>
    <div class="toolbar-form">
        <form method="GET" class="inline-form">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products" aria-label="Search products">
            <button class="btn btn-outline btn-sm">Search</button>
        </form>
        <a class="btn" href="<?= e(url('views/admin/product.php')) ?>">+ Add product</a>
    </div>
</div>

<?php if (!$products): ?>
    <div class="empty">No products found.</div>
<?php else: ?>
<div class="table-wrap card">
<table class="table">
    <thead><tr><th>Image</th><th>Title</th><th>Category</th><th>Material</th><th class="num">Price</th><th>Stock</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td><img class="thumb" src="<?= e(product_image_url($p['product_image'])) ?>" alt=""></td>
            <td><a href="<?= e(url('views/single_product.php?pro_id=' . (int) $p['product_id'])) ?>" target="_blank"><?= e($p['product_title']) ?></a></td>
            <td><?= e($p['cat_name']) ?></td>
            <td><?= e($p['material_name']) ?></td>
            <td class="num"><?= e(money($p['product_price'])) ?></td>
            <td>
                <form class="inline-form" action="<?= e(url('actions/update_stock_action.php')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <input type="number" name="product_stock" value="<?= (int) $p['product_stock'] ?>" min="0"
                           class="qty-input <?= (int) $p['product_stock'] <= LOW_STOCK_THRESHOLD ? 'low' : '' ?>" aria-label="Stock">
                    <button class="btn btn-sm btn-outline" title="Save stock">✓</button>
                </form>
            </td>
            <td class="actions">
                <a class="btn btn-sm" href="<?= e(url('views/admin/product.php?edit_id=' . (int) $p['product_id'])) ?>">Edit</a>
                <form action="<?= e(url('actions/delete_product_action.php')) ?>" method="POST" onsubmit="return confirm('Delete this product?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <button class="btn btn-sm btn-outline btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
