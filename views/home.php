<?php
require_once __DIR__ . '/../core/core.php';

$products = new ProductController();

// ?cat=N / ?brand=N / ?material=N on the home page → filtered list (lab pattern)
$cat      = positive_int($_GET['cat'] ?? null);
$brand    = positive_int($_GET['brand'] ?? null);
$material = positive_int($_GET['material'] ?? null);
$filtered = null;
if ($cat)          { $filtered = $products->getProductsByCategory($cat); }
elseif ($brand)    { $filtered = $products->getProductsByBrand($brand); }
elseif ($material) { $filtered = $products->getProductsByMaterial($material); }

if ($filtered === null) {
    $isHome      = true;  // header floats over the hero
    $latest      = $products->getLatestProducts(4);
    $bestSellers = $products->getBestSellers(4);
    $bestIsReal  = (bool) $bestSellers;
    if (!$bestSellers) {
        $bestSellers = $products->getFeaturedProducts(4); // before the first sale
    }
    $showcase      = $products->getCategoryShowcase();
    $materials     = $products->getAllMaterials();
    $productCount  = $products->countProducts();
}

// Banner photos live in images/ — replace them with the shop's own photos any time.
$img = function (string $name, string $fallback) {
    return is_file(__DIR__ . '/../images/' . $name) ? url('images/' . $name) : url('images/' . $fallback);
};

$pageTitle = 'Household Essentials in Accra';
require __DIR__ . '/layout/header.php';
?>

<?php if ($filtered !== null): ?>
    <h1 class="page-title">Products</h1>
    <?php if (!$filtered): ?>
        <div class="empty">No products found. <a href="<?= e(url('views/all_products.php')) ?>">Browse all products</a></div>
    <?php else: ?>
        <div class="grid products-grid"><?php foreach ($filtered as $p) { include __DIR__ . '/partials/product_card.php'; } ?></div>
    <?php endif; ?>
<?php else: ?>

<!-- Hero ------------------------------------------------------------------>
<section class="hero" style="--hero-sm:url('<?= e($img('hero-1920.jpg', 'logo-full.jpg')) ?>'); --hero-lg:url('<?= e($img('hero-3840.jpg', 'hero-1920.jpg')) ?>')">
    <div class="hero-bottom">
        <h1 class="hero-title"><?= fancy('Everyday Essentials') ?></h1>
    </div>
</section>

<!-- Intro split ----------------------------------------------------------->
<section class="intro">
    <div class="intro-img"><img src="<?= e($img('intro.jpg', 'logo-full.jpg')) ?>" alt="Kitchen drawer with cutlery" loading="lazy"></div>
    <div class="intro-text">
        <h2 class="display"><?= fancy('Quality Essentials.') ?><br>Built to Last.</h2>
        <div class="stats">
            <div><strong><?= (int) $productCount ?>+</strong><span>Household products</span></div>
            <div><strong><?= count($materials) ?></strong><span>Materials to choose from</span></div>
            <div><strong>7 days</strong><span>Easy returns</span></div>
        </div>
        <p>From the kitchen to the laundry line, Janet Green brings durable plastic, stainless steel, ceramic and wooden essentials straight from the importer — at fair prices, with fast pickup or delivery across Accra.</p>
        <a class="btn" href="<?= e(url('views/all_products.php')) ?>">Explore the shop</a>
    </div>
</section>

<!-- New arrivals ---------------------------------------------------------->
<section class="home-section">
    <div class="section-row">
        <h2 class="section-title"><?= fancy('New Arrivals') ?></h2>
        <div class="section-note">
            <p>Fresh stock, newly added and ready for pickup or delivery.</p>
            <a href="<?= e(url('views/new_arrivals.php')) ?>">↳ Explore all</a>
        </div>
    </div>
    <div class="grid products-grid four"><?php foreach ($latest as $p) { include __DIR__ . '/partials/product_card.php'; } ?></div>
</section>

<!-- Banner + categories --------------------------------------------------->
<section class="home-section" id="categories">
    <div class="band" style="background-image:url('<?= e($img('band.jpg', 'logo-full.jpg')) ?>')">
        <p class="band-text">tools that shape<br>the home</p>
        <span class="band-script" aria-hidden="true">Home</span>
    </div>
    <div class="cat-row">
        <?php foreach ($showcase as $c): $cimg = $c['sample_image'] ? product_image_url($c['sample_image']) : url('images/placeholder.svg'); ?>
            <a class="cat-card" href="<?= e(url('views/all_products.php?cat=' . (int) $c['cat_id'])) ?>">
                <img src="<?= e($cimg) ?>" alt="" loading="lazy">
                <span><strong><?= e($c['cat_name']) ?></strong><small><?= (int) $c['product_count'] ?> items ↳</small></span>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="material-links">
        <span class="muted">Shop by material:</span>
        <?php foreach ($materials as $m): ?>
            <a href="<?= e(url('views/all_products.php?material=' . (int) $m['material_id'])) ?>"><?= e($m['material_name']) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Best sellers ---------------------------------------------------------->
<section class="home-section">
    <div class="section-row">
        <h2 class="section-title"><?= fancy($bestIsReal ? 'Best Sellers' : 'Featured Picks') ?></h2>
        <div class="section-note">
            <p><?= $bestIsReal ? 'Popular picks, based on what our customers buy most.' : 'Hand-picked favourites from across the store.' ?></p>
            <a href="<?= e(url('views/all_products.php')) ?>">↳ Explore all</a>
        </div>
    </div>
    <?php if ($bestSellers): ?>
        <div class="grid products-grid four"><?php foreach ($bestSellers as $p) { include __DIR__ . '/partials/product_card.php'; } ?></div>
    <?php else: ?>
        <div class="empty">No products yet. Please check back soon.</div>
    <?php endif; ?>
</section>

<!-- Confidence ------------------------------------------------------------>
<section class="home-section">
    <h2 class="section-title"><?= fancy('Shop with Confidence') ?></h2>
    <div class="perks">
        <div>
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
            <strong>Mobile Money &amp; Card</strong><span>Secure checkout powered by Paystack.</span>
        </div>
        <div>
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>
            <strong>Delivery in Accra</strong><span>Or free pickup from our shop at <?= e(STORE_ADDRESS) ?>.</span>
        </div>
        <div>
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
            <strong>Importer Prices</strong><span>Fair prices for homes and businesses.</span>
        </div>
        <div>
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="m9 12 2 2 4-4"/></svg>
            <strong>7-Day Returns</strong><span>Damaged or wrong item? We'll make it right.</span>
        </div>
    </div>
</section>

<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
