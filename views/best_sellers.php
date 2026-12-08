<?php
/** Best Sellers: most-bought products (falls back to featured picks before the first sale). */
require_once __DIR__ . '/../core/core.php';

$ctl      = new ProductController();
$products = $ctl->getBestSellers(12);
$isReal   = (bool) $products;
if (!$products) {
    $products = $ctl->getFeaturedProducts(12);
}
$pageTitle = 'Best Sellers';
require __DIR__ . '/layout/header.php';
?>

<section class="page-hero">
    <div>
        <span class="eyebrow-dark"><?= $isReal ? 'Customer favourites' : 'Our picks' ?></span>
        <h1 class="display"><?= fancy('Best Sellers') ?></h1>
    </div>
    <p class="muted"><?= $isReal ? 'The household essentials our customers buy most — tried, tested and loved in homes across Accra.' : 'Hand-picked favourites from across the store. This page will show our most-bought products once orders start coming in.' ?></p>
</section>

<?php if (!$products): ?>
    <div class="empty">No products yet. Please check back soon.</div>
<?php else: ?>
    <div class="grid products-grid">
        <?php foreach ($products as $p) { include __DIR__ . '/partials/product_card.php'; } ?>
    </div>
    <div class="center" style="margin-top: 36px">
        <a class="btn btn-outline" href="<?= e(url('views/all_products.php')) ?>">Shop all products</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
