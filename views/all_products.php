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
require_once __DIR__ . '/../core/core.php';

$ctl = new ProductController();

$activeFilters = [
    'cat'      => positive_int($_GET['cat'] ?? null) ?? 0,
    'material' => positive_int($_GET['material'] ?? null) ?? 0,
];
// Price: one of the sidebar bands, or a typed-in min / max range (GH₵)
$bands    = $ctl->getPriceBands();
$minPrice = is_numeric($_GET['min_price'] ?? null) ? max(0, min(100000, (float) $_GET['min_price'])) : 0;
$maxPrice = is_numeric($_GET['max_price'] ?? null) ? max(0, min(100000, (float) $_GET['max_price'])) : 0;
if ($minPrice && $maxPrice && $minPrice > $maxPrice) {
    [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
}
$activeFilters += [
    'price'     => !$minPrice && !$maxPrice && isset($bands[$_GET['price'] ?? '']) ? $_GET['price'] : '',
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'pack'      => in_array($_GET['pack'] ?? '', ['set', 'single'], true) ? $_GET['pack'] : '',
];
$sort    = in_array($_GET['sort'] ?? '', ['newest', 'price_asc', 'price_desc', 'name'], true) ? $_GET['sort'] : 'newest';
$page    = positive_int($_GET['page'] ?? 1) ?? 1;

// ?group=kitchen etc. — a main-menu department (several categories at once)
$groups    = nav_groups($ctl->getShopCategories());
$groupSlug = isset($groups[$_GET['group'] ?? '']) ? $_GET['group'] : '';
$groupCats = $groupSlug ? array_map(fn($c) => (int) $c['cat_id'], $groups[$groupSlug]['cats']) : [];

$result = $ctl->filterProducts($activeFilters + ['cats' => $activeFilters['cat'] ? [] : $groupCats], $sort, $page, 12);

// Heading from the chosen filters
$labels = [];
if ($activeFilters['cat'] && ($c = $ctl->getCategoryById($activeFilters['cat'])))           $labels[] = $c['cat_name'];
if ($activeFilters['material'] && ($m = $ctl->getMaterialById($activeFilters['material']))) $labels[] = $m['material_name'];
if (!$labels && $groupSlug) $labels[] = $groups[$groupSlug]['label'];
$pageTitle = $labels ? implode(' · ', $labels) : 'All Products';

// Price / item type are shown under the heading, next to the product count
$extra = [];
if ($activeFilters['price'])                                                                  $extra[] = $bands[$activeFilters['price']][0];
if ($minPrice || $maxPrice) $extra[] = $maxPrice ? ($minPrice ? money($minPrice) . ' – ' . money($maxPrice) : 'Up to ' . money($maxPrice)) : money($minPrice) . ' and above';
if ($activeFilters['pack'])                                                                   $extra[] = $activeFilters['pack'] === 'set' ? 'Sets & multipacks' : 'Single items';

/** Rebuild the current query string with overrides (for sort + pagination links). */
$qs = function (array $override) use ($activeFilters, $sort, $groupSlug) {
    $params = array_filter($activeFilters + ['group' => $groupSlug, 'sort' => $sort]);
    return url('views/all_products.php?' . http_build_query(array_merge($params, $override)));
};

require __DIR__ . '/layout/header.php';
?>

<div class="shop-layout">
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <section>
        <div class="toolbar">
            <div>
                <h1 class="page-title"><?= e($pageTitle) ?></h1>
                <p class="muted"><?= (int) $result['total'] ?> product<?= $result['total'] == 1 ? '' : 's' ?><?= $extra ? ' · ' . e(implode(' · ', $extra)) : '' ?></p>
            </div>
            <form method="GET" class="toolbar-form">
                <?php if ($groupSlug): ?><input type="hidden" name="group" value="<?= e($groupSlug) ?>"><?php endif; ?>
                <?php foreach (array_filter($activeFilters) as $k => $v): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $v) ?>">
                <?php endforeach; ?>
                <select name="sort" onchange="this.form.submit()" aria-label="Sort products">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
                </select>
                <noscript><button class="btn btn-sm">Apply</button></noscript>
            </form>
        </div>

        <?php if (!$result['rows']): ?>
            <div class="empty">No products match these filters. <a href="<?= e(url('views/all_products.php' . ($groupSlug ? '?group=' . $groupSlug : ''))) ?>">Clear filters</a></div>
        <?php else: ?>
            <div class="grid products-grid">
                <?php foreach ($result['rows'] as $p) { include __DIR__ . '/partials/product_card.php'; } ?>
            </div>
        <?php endif; ?>

        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                    <a href="<?= e($qs(['page' => $i])) ?>" class="<?= $i === $result['page'] ? 'on' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
