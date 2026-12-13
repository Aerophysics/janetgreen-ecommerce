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

$ctl        = new ProductController();
$categories = $ctl->getAllCategories();
$materials  = $ctl->getAllMaterials();

// Edit mode when ?edit_id=N is present
$editId  = positive_int($_GET['edit_id'] ?? null);
$product = $editId ? $ctl->getProductById($editId) : null;
$extras  = $product ? $ctl->getProductImages($editId) : [];
if ($editId && !$product) {
    flash('error', 'Product not found.');
    redirect('views/admin/products.php');
}

/** Field value: old input (after a validation error) → product row (edit) → default */
$val = function (string $k, $default = '') use ($product) {
    return e($_SESSION['old'][$k] ?? ($product[$k] ?? $default));
};
$sel = function (string $k, $id) use ($product) {
    $current = $_SESSION['old'][$k] ?? ($product[$k] ?? null);
    return (string) $current === (string) $id ? 'selected' : '';
};

$pageTitle = $product ? 'Edit Product' : 'Add Product';
require __DIR__ . '/../layout/header.php';
?>

<nav class="breadcrumb"><a href="<?= e(url('views/admin/products.php')) ?>">Products</a> / <span><?= $product ? 'Edit' : 'Add' ?></span></nav>
<h1 class="page-title"><?= $product ? 'Edit product' : 'Add a new product' ?></h1>

<?php if (!$categories || !$materials): ?>
    <div class="alert alert-error">Before adding products, create at least one
        <a href="<?= e(url('views/admin/category.php')) ?>">category</a> and
        <a href="<?= e(url('views/admin/material.php')) ?>">material</a>.</div>
<?php endif; ?>

<form id="product-form" class="card form product-form"
      action="<?= e(url($product ? 'actions/update_product_action.php' : 'actions/add_product_action.php')) ?>"
      method="POST" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($product): ?><input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>"><?php endif; ?>

    <div class="form-cols">
        <div>
            <div class="field">
                <label for="product_title">Product title</label>
                <input type="text" id="product_title" name="product_title" required maxlength="200" value="<?= $val('product_title') ?>">
                <small class="error-msg" id="product_title-error"></small>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="product_price">Price (GHS)</label>
                    <input id="product_price" name="product_price" type="number" step="0.01" min="0.01" required value="<?= $val('product_price') ?>">
                    <small class="error-msg" id="product_price-error"></small>
                </div>
                <div class="field">
                    <label for="product_stock">Quantity in stock</label>
                    <input id="product_stock" name="product_stock" type="number" step="1" min="0" required value="<?= $val('product_stock', '0') ?>">
                    <small class="error-msg" id="product_stock-error"></small>
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="product_cat">Category</label>
                    <select id="product_cat" name="product_cat" required>
                        <option value="">Choose…</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['cat_id'] ?>" <?= $sel('product_cat', $c['cat_id']) ?>><?= e($c['cat_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="error-msg" id="product_cat-error"></small>
                </div>
                <div class="field">
                    <label for="product_material">Material</label>
                    <select id="product_material" name="product_material" required>
                        <option value="">Choose…</option>
                        <?php foreach ($materials as $m): ?>
                            <option value="<?= (int) $m['material_id'] ?>" <?= $sel('product_material', $m['material_id']) ?>><?= e($m['material_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="error-msg" id="product_material-error"></small>
                </div>
            </div>
            <div class="field">
                <label for="product_desc">Description</label>
                <textarea id="product_desc" name="product_desc" rows="5" maxlength="5000"><?= $val('product_desc') ?></textarea>
            </div>
            <div class="field">
                <label for="product_keywords">Search keywords <small class="muted">(comma separated)</small></label>
                <input type="text" id="product_keywords" name="product_keywords" maxlength="200" value="<?= $val('product_keywords') ?>" placeholder="e.g. broom, sweeping, cleaning">
            </div>
        </div>

        <div>
            <div class="field">
                <label for="product_image">Product image <small class="muted">(JPG/PNG/WEBP/GIF, max 2 MB)</small></label>
                <img id="image-preview" class="image-preview" src="<?= e(product_image_url($product['product_image'] ?? null)) ?>" alt="Preview">
                <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="image-preview">
                <?php if ($product): ?><small class="hint">Leave empty to keep the current image.</small><?php endif; ?>
                <small class="error-msg" id="product_image-error"></small>
            </div>

            <div class="field">
                <label for="gallery">Other angles <small class="muted">(optional, up to <?= ProductController::MAX_EXTRA_IMAGES ?> photos)</small></label>
                <?php if ($extras): ?>
                    <div class="gallery-admin">
                        <?php foreach ($extras as $img): ?>
                            <label class="gallery-admin-item">
                                <img src="<?= e(product_image_url($img['image_file'])) ?>" alt="">
                                <span><input type="checkbox" name="remove_images[]" value="<?= (int) $img['image_id'] ?>"> Remove</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <input type="file" id="gallery" name="gallery[]" multiple accept="image/jpeg,image/png,image/gif,image/webp">
                <small class="hint">Customers see the main photo first and these when they click it.</small>
                <small class="error-msg" id="gallery-error"></small>
            </div>
        </div>
    </div>

    <div class="cart-actions">
        <a class="btn btn-outline" href="<?= e(url('views/admin/products.php')) ?>">Cancel</a>
        <span class="spacer"></span>
        <button type="submit" class="btn btn-lg"><?= $product ? 'Save changes' : 'Add product' ?></button>
    </div>
</form>

<?php clear_old(); require __DIR__ . '/../layout/footer.php'; ?>
