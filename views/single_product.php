<?php
/*
 * AI Declaration (Customer views)
 * Your contribution: 70%
 *     I handled the page list and flow, what each page shows, the pickup-only and no-returns wording,
 *     contact details and policies, the reference designs I chose, every layout fix I asked for, and
 *     testing each page on phone and desktop.
 *     Why I did this myself: the look, wording and flow of the shop must match the owner's business
 *     and what customers in Accra expect.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the HTML/PHP page templates and form markup, from my page designs from my
 *     instructions.
 *     Why AI: to turn my page designs into consistent markup quickly.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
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
$stock   = (int) $product['product_stock'];
$gallery = $ctl->getGallery($product);   // main photo first, then the other angles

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
foreach (nav_groups($ctl->getShopCategories()) as $slug => $g) {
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
    <!-- Photos: main view with arrows, the other views underneath; click to enlarge -->
    <div class="pdp-media">
    <div class="pdp-gallery">
        <button type="button" class="pdp-zoom" data-gallery-open aria-label="Enlarge photo">
            <img class="pdp-main-img" src="<?= e(product_image_url($gallery[0])) ?>" alt="<?= e($product['product_title']) ?>">
        </button>
        <span class="pdp-zoom-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21M10.5 7.5v6M7.5 10.5h6"/></svg>
        </span>
        <?php if (count($gallery) > 1): ?>
            <div class="pdp-arrows">
                <button type="button" data-pdp-step="-1" aria-label="Previous photo"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 5l-7 7 7 7"/></svg></button>
                <button type="button" data-pdp-step="1" aria-label="Next photo"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5l7 7-7 7"/></svg></button>
            </div>
        <?php endif; ?>
        <?php if ($stock < 1): ?>
            <span class="badge badge-out">Out of stock</span>
        <?php elseif ($stock <= 5): ?>
            <span class="badge badge-low">Almost gone</span>
        <?php endif; ?>
    </div>
    <?php if (count($gallery) > 1): ?>
        <div class="pdp-thumbs" role="group" aria-label="Product views">
            <?php foreach ($gallery as $i => $file): ?>
                <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-pdp-index="<?= $i ?>"
                        data-full="<?= e(product_image_url($file)) ?>" aria-label="View <?= $i + 1 ?> of <?= count($gallery) ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>">
                    <img src="<?= e(product_image_url($file)) ?>" alt="" loading="lazy">
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>

    <!-- Buying panel ----------------------------------------------------------->
    <div class="pdp-info">
        <p class="pdp-eyebrow"><?= e($product['cat_name']) ?> · <?= e($product['material_name']) ?></p>
        <h1 class="pdp-title"><?= e($product['product_title']) ?></h1>
        <p class="pdp-price"><?= e(money($product['product_price'])) ?></p>

        <dl class="pdp-attrs">
            <div><dt>Material:</dt><dd><a href="<?= e(url('views/all_products.php?material=' . (int) $product['product_material'])) ?>"><?= e($product['material_name']) ?></a></dd></div>
        </dl>

        <p class="pdp-stock <?= $stock < 1 ? 'out' : ($stock <= 5 ? 'low' : 'in') ?>">
            <span></span><?= $stock < 1 ? 'Out of stock — check back soon' : ($stock <= 5 ? "Only $stock left — order soon" : 'In stock, ready for pickup') ?>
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
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
                <span><strong>Pay securely</strong> with Mobile Money or card</span>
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
                    <dt>Product code</dt><dd>JG-<?= str_pad((string) (int) $product['product_id'], 4, '0', STR_PAD_LEFT) ?></dd>
                </dl>
            </details>
            <details>
                <summary>Pickup</summary>
                <div>
                    <p>Collect for free from our shop in <?= e(STORE_ADDRESS) ?>, usually ready within 1 working day. We call you when it's ready. We don't offer delivery.</p>
                    <p>All sales are final, so please check your items when you collect them. <a href="<?= e(url('views/policies.php#terms')) ?>">Terms of sale</a></p>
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

<dialog class="lightbox" id="pdp-lightbox" aria-label="Photos of <?= e($product['product_title']) ?>" data-title="<?= e($product['product_title']) ?>">
    <button type="button" class="lb-close" data-lb-close aria-label="Close">&times;</button>
    <div class="lb-stage">
        <?php if (count($gallery) > 1): ?><button type="button" class="lb-nav lb-prev" data-lb-step="-1" aria-label="Previous photo">&#8249;</button><?php endif; ?>
        <img class="lb-img" alt="">
        <?php if (count($gallery) > 1): ?><button type="button" class="lb-nav lb-next" data-lb-step="1" aria-label="Next photo">&#8250;</button><?php endif; ?>
    </div>
    <?php if (count($gallery) > 1): ?>
        <p class="lb-count" aria-live="polite"></p>
        <div class="lb-thumbs">
            <?php foreach ($gallery as $i => $file): ?>
                <!-- photos load only when the viewer is opened (data-src) -->
                <button type="button" data-lb-index="<?= $i ?>" data-full="<?= e(product_image_url($file)) ?>" aria-label="Photo <?= $i + 1 ?>">
                    <img data-src="<?= e(product_image_url($file)) ?>" alt="">
                </button>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <span hidden data-lb-index="0" data-full="<?= e(product_image_url($gallery[0])) ?>"></span>
    <?php endif; ?>
</dialog>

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
