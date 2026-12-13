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
