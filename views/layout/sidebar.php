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
/**
 * Shop sidebar: categories / price / item type / materials. Data comes via ProductController.
 *
 * It only shows what is relevant to the page being viewed:
 *  - in a department (?group=kitchen) or a category, the category list is
 *    limited to that department's categories;
 *  - counts cover in-stock products only (out-of-stock items are never listed),
 *    and options with nothing in them are hidden;
 *  - a block with a single, unselected option is hidden (it would not narrow anything).
 *
 * Optional inputs: $activeFilters = ['cat' => id, 'material' => id, 'price' => band,
 *                  'min_price' => n, 'max_price' => n, 'pack' => 'set'|'single'], $groupSlug
 */
$sideCtl  = new ProductController();
$allCats  = $sideCtl->getShopCategories();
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

$sideCats = $sideSlug ? $sideGrps[$sideSlug]['cats'] : $allCats;
$sideCats = array_values(array_filter($sideCats, fn($c) => (int) $c['product_count'] > 0 || ($active['cat'] ?? 0) === (int) $c['cat_id']));
$scopeIds = !empty($active['cat']) ? [(int) $active['cat']] : ($sideSlug ? array_map(fn($c) => (int) $c['cat_id'], $sideGrps[$sideSlug]['cats']) : []);
$sideMats = $sideCtl->getMaterialsInCategories($scopeIds);
$facets   = $sideCtl->getShopFacetCounts($scopeIds, (int) ($active['material'] ?? 0));
$bands    = $sideCtl->getPriceBands();

$priceRows = [];
foreach ($bands as $key => [$label]) {
    if ($facets['price'][$key] > 0 || ($active['price'] ?? '') === $key) {
        $priceRows[] = ['key' => $key, 'label' => $label, 'count' => $facets['price'][$key]];
    }
}
$packRows = [];
foreach (['set' => 'Sets & multipacks', 'single' => 'Single items'] as $key => $label) {
    if ($facets['pack'][$key] > 0 || ($active['pack'] ?? '') === $key) {
        $packRows[] = ['key' => $key, 'label' => $label, 'count' => $facets['pack'][$key]];
    }
}

/** Builds a catalogue link that toggles one filter, keeping the others and the department. */
$filterLink = function (string $key, $value) use ($active, $sideSlug) {
    $params = array_filter($active);
    if ((string) ($params[$key] ?? '') === (string) $value) {
        unset($params[$key]);
    } else {
        $params[$key] = $value;
    }
    if ($key === 'cat') {               // switching category: the old material may not apply
        unset($params['material']);
    }
    if ($key === 'price') {             // a price band replaces a typed-in range
        unset($params['min_price'], $params['max_price']);
    }
    if ($sideSlug) {
        $params = ['group' => $sideSlug] + $params;
    }
    return url('views/all_products.php' . ($params ? '?' . http_build_query($params) : ''));
};

/** Show a block only if it can narrow the list (2+ options) or something in it is selected. */
$worthShowing = fn(array $rows, string $key) => count($rows) > 1 || !empty($active[$key]);
$clearLink    = url('views/all_products.php' . ($sideSlug ? '?group=' . $sideSlug : ''));
$fmtPrice     = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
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

    <?php if ($priceRows): ?>
    <div class="side-block">
        <h3>Price</h3>
        <ul>
            <?php foreach ($priceRows as $r): $on = ($active['price'] ?? '') === $r['key']; ?>
                <li><a href="<?= e($filterLink('price', $r['key'])) ?>" class="<?= $on ? 'on' : '' ?>">
                    <?= e($r['label']) ?> <span><?= (int) $r['count'] ?></span></a></li>
            <?php endforeach; ?>
        </ul>
        <!-- Own range: replaces a price band, keeps every other filter -->
        <form class="price-range" method="GET" action="<?= e(url('views/all_products.php')) ?>">
            <?php if ($sideSlug): ?><input type="hidden" name="group" value="<?= e($sideSlug) ?>"><?php endif; ?>
            <?php foreach (array_filter($active) as $k => $v): if (in_array($k, ['price', 'min_price', 'max_price'], true)) continue; ?>
                <input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $v) ?>">
            <?php endforeach; ?>
            <label><span class="sr-only">Minimum price (GH₵)</span>
                <input type="number" name="min_price" min="0" step="1" placeholder="Min" inputmode="numeric" value="<?= !empty($active['min_price']) ? e($fmtPrice($active['min_price'])) : '' ?>"></label>
            <span class="price-dash">–</span>
            <label><span class="sr-only">Maximum price (GH₵)</span>
                <input type="number" name="max_price" min="0" step="1" placeholder="Max" inputmode="numeric" value="<?= !empty($active['max_price']) ? e($fmtPrice($active['max_price'])) : '' ?>"></label>
            <button type="submit" class="btn btn-sm">Go</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($worthShowing($packRows, 'pack')): ?>
    <div class="side-block">
        <h3>Item type</h3>
        <ul>
            <?php foreach ($packRows as $r): $on = ($active['pack'] ?? '') === $r['key']; ?>
                <li><a href="<?= e($filterLink('pack', $r['key'])) ?>" class="<?= $on ? 'on' : '' ?>">
                    <?= e($r['label']) ?> <span><?= (int) $r['count'] ?></span></a></li>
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

    <?php if (array_filter($active)): ?>
        <a class="btn btn-outline btn-block" href="<?= e($clearLink) ?>">Clear filters</a>
    <?php endif; ?>
    </div>
</aside>
