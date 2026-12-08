<?php
/**
 * Shop sidebar: categories / materials / brands. Data comes via ProductController.
 *
 * It only shows what is relevant to the page being viewed:
 *  - in a department (?group=kitchen) or a category, the category list is
 *    limited to that department's categories;
 *  - materials and brands only appear if products in the current scope use
 *    them, with counts for that scope;
 *  - a block with a single, unselected option is hidden (it would not narrow anything).
 *
 * Optional inputs: $activeFilters = ['cat' => id, 'material' => id, 'brand' => id], $groupSlug
 */
$sideCtl  = new ProductController();
$allCats  = $sideCtl->getAllCategories();
$active   = $activeFilters ?? [];
$sideGrps = nav_groups($allCats);
$sideSlug = $groupSlug ?? '';

// A category picked from outside a department → use the department it belongs to
if (!$sideSlug && !empty($active['cat'])) {
    foreach ($sideGrps as $slug => $g) {
        if (in_array((int) $active['cat'], array_map(fn($c) => (int) $c['cat_id'], $g['cats']), true)) {
            $sideSlug = $slug;
            break;
        }
    }
}

$sideCats  = $sideSlug ? $sideGrps[$sideSlug]['cats'] : $allCats;
$scopeIds  = !empty($active['cat']) ? [(int) $active['cat']] : ($sideSlug ? array_map(fn($c) => (int) $c['cat_id'], $sideCats) : []);
$sideMats   = $sideCtl->getMaterialsInCategories($scopeIds);
$sideBrands = $sideCtl->getBrandsInCategories($scopeIds);

/** Builds a catalogue link that toggles one filter, keeping the others and the department. */
$filterLink = function (string $key, int $id) use ($active, $sideSlug) {
    $params = array_filter($active);
    if (($params[$key] ?? 0) === $id) {
        unset($params[$key]);
    } else {
        $params[$key] = $id;
    }
    if ($key === 'cat') {               // switching category: old material/brand may not apply
        unset($params['material'], $params['brand']);
    }
    if ($sideSlug) {
        $params = ['group' => $sideSlug] + $params;
    }
    return url('views/all_products.php' . ($params ? '?' . http_build_query($params) : ''));
};

/** Show a block only if it can narrow the list (2+ options) or something in it is selected. */
$worthShowing = fn(array $rows, string $key) => count($rows) > 1 || !empty($active[$key]);
$clearLink    = url('views/all_products.php' . ($sideSlug ? '?group=' . $sideSlug : ''));
?>
<aside class="sidebar" id="filters">
    <button type="button" class="filter-toggle" aria-controls="filter-body">Filter <?= $sideSlug ? e($sideGrps[$sideSlug]['label']) : 'products' ?> <span>▾</span></button>
    <div class="filter-body" id="filter-body">
    <?php if ($sideSlug): ?>
        <a class="side-back" href="<?= e(url('views/all_products.php')) ?>">← All departments</a>
    <?php endif; ?>

    <?php if ($worthShowing($sideCats, 'cat')): ?>
    <div class="side-block">
        <h3><?= $sideSlug ? e($sideGrps[$sideSlug]['label']) : 'Categories' ?></h3>
        <ul>
            <?php if ($sideSlug): ?>
                <li><a href="<?= e($clearLink) ?>" class="<?= empty($active['cat']) ? 'on' : '' ?>">All <?= e($sideGrps[$sideSlug]['label']) ?></a></li>
            <?php endif; ?>
            <?php foreach ($sideCats as $c): $on = ($active['cat'] ?? 0) === (int) $c['cat_id']; ?>
                <li><a href="<?= e($filterLink('cat', (int) $c['cat_id'])) ?>" class="<?= $on ? 'on' : '' ?>">
                    <?= e($c['cat_name']) ?> <span><?= (int) $c['product_count'] ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if ($worthShowing($sideMats, 'material')): ?>
    <div class="side-block">
        <h3>Material</h3>
        <ul>
            <?php foreach ($sideMats as $m): $on = ($active['material'] ?? 0) === (int) $m['material_id']; ?>
                <li><a href="<?= e($filterLink('material', (int) $m['material_id'])) ?>" class="<?= $on ? 'on' : '' ?>">
                    <?= e($m['material_name']) ?> <span><?= (int) $m['product_count'] ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if ($worthShowing($sideBrands, 'brand')): ?>
    <div class="side-block">
        <h3>Brand</h3>
        <ul>
            <?php foreach ($sideBrands as $b): $on = ($active['brand'] ?? 0) === (int) $b['brand_id']; ?>
                <li><a href="<?= e($filterLink('brand', (int) $b['brand_id'])) ?>" class="<?= $on ? 'on' : '' ?>">
                    <?= e($b['brand_name']) ?> <span><?= (int) $b['product_count'] ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if (array_filter($active)): ?>
        <a class="btn btn-outline btn-block" href="<?= e($clearLink) ?>">Clear filters</a>
    <?php endif; ?>
    </div>
</aside>
