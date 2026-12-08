<?php
/** Product detail page: large photo on the left, buying panel on the right. */
require_once __DIR__ . '/../core/core.php';

$id = positive_int($_GET['pro_id'] ?? null);
if (!$id) {
    redirect('index.php');
}

$ctl     = new ProductController();
$product = $ctl->getProductById($id);
if (!$product) {
    flash('error', 'That product could not be found.');
    redirect('views/all_products.php');
}
$stock = (int) $product['product_stock'];

// "You may also like": same category first, topped up with other products to fill a row of 4.
$related = $ctl->getRelatedProducts((int) $product['product_cat'], $id);
if (count($related) < 4) {
    $seen = array_merge([$id], array_map(fn($r) => (int) $r['product_id'], $related));
    foreach ($ctl->getFeaturedProducts(12) as $extra) {
        if (count($related) >= 4) break;
        if (!in_array((int) $extra['product_id'], $seen, true)) {
            $related[] = $extra;
            $seen[]    = (int) $extra['product_id'];
        }
    }
}

// Department for the breadcrumb (e.g. Kitchen & Dining)
$dept = null;
foreach (nav_groups($ctl->getAllCategories()) as $slug => $g) {
    foreach ($g['cats'] as $gc) {
        if ((int) $gc['cat_id'] === (int) $product['product_cat']) { $dept = ['slug' => $slug, 'label' => $g['label']]; }
    }
}
$pageTitle = $product['product_title'];
require __DIR__ . '/layout/header.php';
?>

<nav class="breadcrumb pdp-crumbs" aria-label="Breadcrumb">
    <a href="<?= e(url('index.php')) ?>">Home</a> /
    <?php if ($dept): ?><a href="<?= e(url('views/all_products.php?group=' . $dept['slug'])) ?>"><?= e($dept['label']) ?></a> /<?php endif; ?>
    <a href="<?= e(url('views/all_products.php?cat=' . (int) $product['product_cat'])) ?>"><?= e($product['cat_name']) ?></a> /
    <span><?= e($product['product_title']) ?></span>
</nav>

<div class="pdp">
    <!-- Photo ---------------------------------------------------------------->
    <div class="pdp-gallery">
        <img src="<?= e(product_image_url($product['product_image'])) ?>" alt="<?= e($product['product_title']) ?>">
        <?php if ($stock < 1): ?>
            <span class="badge badge-out">Out of stock</span>
        <?php elseif ($stock <= 5): ?>
            <span class="badge badge-low">Almost gone</span>
        <?php endif; ?>
    </div>

    <!-- Buying panel ----------------------------------------------------------->
    <div class="pdp-info">
        <p class="pdp-eyebrow"><?= e($product['cat_name']) ?> · <?= e($product['material_name']) ?></p>
        <h1 class="pdp-title"><?= e($product['product_title']) ?></h1>
        <p class="pdp-price"><?= e(money($product['product_price'])) ?></p>

        <dl class="pdp-attrs">
            <div><dt>Material:</dt><dd><a href="<?= e(url('views/all_products.php?material=' . (int) $product['product_material'])) ?>"><?= e($product['material_name']) ?></a></dd></div>
            <div><dt>Brand:</dt><dd><a href="<?= e(url('views/all_products.php?brand=' . (int) $product['product_brand'])) ?>"><?= e($product['brand_name']) ?></a></dd></div>
        </dl>

        <p class="pdp-stock <?= $stock < 1 ? 'out' : ($stock <= 5 ? 'low' : 'in') ?>">
            <span></span><?= $stock < 1 ? 'Out of stock — check back soon' : ($stock <= 5 ? "Only $stock left — order soon" : 'In stock, ready for pickup or delivery') ?>
        </p>

        <?php if ($stock > 0): ?>
            <form action="<?= e(url('actions/add_to_cart_action.php')) ?>" method="POST" class="pdp-buy">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                <div class="pdp-qty-row">
                    <label for="pdp-qty">Qty</label>
                    <span class="qty-stepper" data-max="<?= $stock ?>">
                        <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
                        <input type="number" id="pdp-qty" name="qty" value="1" min="1" max="<?= $stock ?>">
                        <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                    </span>
                </div>
                <button type="submit" class="btn btn-lg btn-block btn-square">Add to bag</button>
                <button type="submit" name="go_to_cart" value="1" class="btn btn-lg btn-block btn-outline btn-square">Buy now</button>
            </form>
        <?php else: ?>
            <button class="btn btn-lg btn-block btn-square" disabled>Out of stock</button>
        <?php endif; ?>

        <ul class="pdp-services">
            <li>
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 21V9l8-6 8 6v12M9 21v-6h6v6"/></svg>
                <span><strong>Free pickup</strong> from our shop in <?= e(STORE_ADDRESS) ?></span>
            </li>
            <li>
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>
                <span><strong>Delivery within Accra</strong> for <?= e(money(DELIVERY_FEE)) ?>, in 1–2 working days</span>
            </li>
            <li>
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
                <span><strong>Pay securely</strong> with Mobile Money or card</span>
            </li>
            <li>
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 12a8 8 0 1 0 2.3-5.6M4 4v4h4"/></svg>
                <span><strong>7-day returns</strong> on damaged or wrong items</span>
            </li>
        </ul>

        <div class="pdp-accordion">
            <details open>
                <summary>Description</summary>
                <div><?= $product['product_desc'] ? nl2br(e($product['product_desc'])) : '<span class="muted">No description yet.</span>' ?></div>
            </details>
            <details>
                <summary>Details</summary>
                <dl class="pdp-specs">
                    <dt>Category</dt><dd><a href="<?= e(url('views/all_products.php?cat=' . (int) $product['product_cat'])) ?>"><?= e($product['cat_name']) ?></a></dd>
                    <dt>Material</dt><dd><?= e($product['material_name']) ?></dd>
                    <dt>Brand</dt><dd><?= e($product['brand_name']) ?></dd>
                    <dt>Product code</dt><dd>JG-<?= str_pad((string) (int) $product['product_id'], 4, '0', STR_PAD_LEFT) ?></dd>
                </dl>
            </details>
            <details>
                <summary>Delivery &amp; Returns</summary>
                <div>
                    <p>Collect for free from our shop in <?= e(STORE_ADDRESS) ?>, or have it delivered anywhere in Accra for <?= e(money(DELIVERY_FEE)) ?> (1–2 working days).</p>
                    <p>Items that arrive damaged or aren't what you ordered can be returned within 7 days for a replacement or full refund. <a href="<?= e(url('views/policies.php#returns')) ?>">Full returns policy</a></p>
                </div>
            </details>
        </div>

        <?php if ($product['product_keywords']): ?>
            <div class="tags pdp-tags">
                <?php foreach (array_filter(array_map('trim', explode(',', $product['product_keywords']))) as $kw): ?>
                    <a href="<?= e(url('views/search_results.php?user_query=' . urlencode($kw))) ?>">#<?= e($kw) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($related): ?>
<section class="home-section pdp-related">
    <div class="section-row">
        <h2 class="section-title"><?= fancy('You May Also Like') ?></h2>
        <div class="section-note"><a href="<?= e(url('views/all_products.php?cat=' . (int) $product['product_cat'])) ?>">↳ More <?= e($product['cat_name']) ?></a></div>
    </div>
    <div class="grid products-grid four"><?php foreach ($related as $p) { include __DIR__ . '/partials/product_card.php'; } ?></div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
