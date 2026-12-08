<?php
/** New Arrivals: the most recently added products, newest first. */
require_once __DIR__ . '/../core/core.php';

$latest    = (new ProductController())->getLatestProducts(12);
$pageTitle = 'New Arrivals';

require __DIR__ . '/layout/header.php';
?>

<section class="page-hero">
    <div>
        <span class="eyebrow-dark">Just landed</span>
        <h1 class="display"><?= fancy('New Arrivals') ?></h1>
    </div>
    <p class="muted">The latest household essentials added to our shelves — fresh stock, ready for pickup in Accra or delivery to your door.</p>
</section>

<?php if (!$latest): ?>
    <div class="empty">No new products yet. Please check back soon.</div>
<?php else: ?>
    <div class="grid products-grid">
        <?php foreach ($latest as $p) { include __DIR__ . '/partials/product_card.php'; } ?>
    </div>
    <div class="center" style="margin-top: 36px">
        <a class="btn btn-outline" href="<?= e(url('views/all_products.php')) ?>">Browse all products</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
