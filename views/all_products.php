<?php
require_once __DIR__ . '/../core/core.php';

$ctl = new ProductController();

$activeFilters = [
    'cat'      => positive_int($_GET['cat'] ?? null) ?? 0,
    'material' => positive_int($_GET['material'] ?? null) ?? 0,
    'brand'    => positive_int($_GET['brand'] ?? null) ?? 0,
];
$sort    = in_array($_GET['sort'] ?? '', ['newest', 'price_asc', 'price_desc', 'name'], true) ? $_GET['sort'] : 'newest';
$inStock = !empty($_GET['in_stock']);
$page    = positive_int($_GET['page'] ?? 1) ?? 1;

// ?group=kitchen etc. — a main-menu department (several categories at once)
$groups    = nav_groups($ctl->getAllCategories());
$groupSlug = isset($groups[$_GET['group'] ?? '']) ? $_GET['group'] : '';
$groupCats = $groupSlug ? array_map(fn($c) => (int) $c['cat_id'], $groups[$groupSlug]['cats']) : [];

$result = $ctl->filterProducts($activeFilters + ['in_stock' => $inStock, 'cats' => $activeFilters['cat'] ? [] : $groupCats], $sort, $page, 12);

// Heading from the chosen filters
$labels = [];
if ($activeFilters['cat'] && ($c = $ctl->getCategoryById($activeFilters['cat'])))           $labels[] = $c['cat_name'];
if ($activeFilters['material'] && ($m = $ctl->getMaterialById($activeFilters['material']))) $labels[] = $m['material_name'];
if ($activeFilters['brand'] && ($b = $ctl->getBrandById($activeFilters['brand'])))          $labels[] = $b['brand_name'];
if (!$labels && $groupSlug) $labels[] = $groups[$groupSlug]['label'];
$pageTitle = $labels ? implode(' · ', $labels) : 'All Products';

/** Rebuild the current query string with overrides (for sort + pagination links). */
$qs = function (array $override) use ($activeFilters, $sort, $inStock, $groupSlug) {
    $params = array_filter($activeFilters + ['group' => $groupSlug, 'sort' => $sort, 'in_stock' => $inStock ? 1 : 0]);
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
                <p class="muted"><?= (int) $result['total'] ?> product<?= $result['total'] == 1 ? '' : 's' ?></p>
            </div>
            <form method="GET" class="toolbar-form">
                <?php if ($groupSlug): ?><input type="hidden" name="group" value="<?= e($groupSlug) ?>"><?php endif; ?>
                <?php foreach (array_filter($activeFilters) as $k => $v): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= (int) $v ?>">
                <?php endforeach; ?>
                <label class="check"><input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?> onchange="this.form.submit()"> In stock only</label>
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
            <div class="empty">No products found. <a href="<?= e(url('views/all_products.php')) ?>">Clear filters</a></div>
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
