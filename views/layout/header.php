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
 * Shared page header. Expects core.php to be loaded and optionally $pageTitle.
 * Set $isHome = true before including to float the header over the home hero.
 * View layer: HTML + minimal PHP (session-based nav, cart summary).
 */
$cartCtl    = new CartController();
$cartCount  = $cartCtl->getCartCount(guest_bag_key(), cart_customer_id());
$cartItems  = $cartCtl->getCartItems(guest_bag_key(), cart_customer_id());
$cartTotal  = $cartCtl->getCartTotal(guest_bag_key(), cart_customer_id());
$openBag    = !empty($_SESSION['open_minicart']);      // set right after "Add to cart"
unset($_SESSION['open_minicart']);
$navCtl     = new ProductController();
$navCats    = $navCtl->getShopCategories();
$navMats    = $navCtl->getShopMaterials();
$navGroups  = nav_groups($navCats);
// Which department is open? (?group=… or a category that belongs to one)
$curGroup   = $_GET['group'] ?? '';
$curCat     = (int) ($_GET['cat'] ?? 0);
foreach ($navGroups as $gSlug => $g) {
    foreach ($g['cats'] as $gc) {
        if ($curCat && (int) $gc['cat_id'] === $curCat) { $curGroup = $gSlug; }
    }
}
$flashOk    = take_flash('success');
$flashErr   = take_flash('error');
$searchTerm = isset($_GET['user_query']) ? clean($_GET['user_query']) : '';
$currentUri = $_SERVER['SCRIPT_NAME'] ?? '';
$isActive   = function (string $needle) use ($currentUri) { return strpos($currentUri, $needle) !== false; };
$navActive  = function (string $needle) use ($isActive) { return $isActive($needle) ? ' class="active"' : ''; };
$onSearch   = $isActive('search_results');
$isHome     = !empty($isHome);
?>
<!DOCTYPE html>
<html lang="en" class="page-inner<?= $isHome ? ' page-home' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Janet Green Plastic Ventures — household goods in Accra: pegs, cutlery, brooms, dustpans, knives, chopping boards and more. Order online, pay with Mobile Money or card.">
    <title><?= e(isset($pageTitle) ? $pageTitle . ' | ' . APP_NAME : APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('images/favicon.png')) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(url('images/logo-mark.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600;1,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/style.css') . '?v=' . filemtime(__DIR__ . '/../../css/style.css')) ?>">
</head>
<body class="<?= $isHome ? 'is-home' : '' ?>" data-suggest-url="<?= e(url('actions/search_suggest_action.php')) ?>">

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="Janet Green Plastic Ventures — home">
            <img src="<?= e(url('images/logo-mark.png')) ?>" alt="" width="40" height="40">
            <span class="brand-text">Janet Green</span>
        </a>

        <nav class="main-nav" aria-label="Main">
            <ul class="nav-links">
                <li><a href="<?= e(url('views/new_arrivals.php')) ?>"<?= $navActive('new_arrivals') ?>>New Arrivals</a></li>
                <?php foreach ($navGroups as $gSlug => $g): $gOn = $isActive('all_products') && $curGroup === $gSlug; ?>
                    <li class="has-drop">
                        <a href="<?= e(url('views/all_products.php?group=' . $gSlug)) ?>"<?= $gOn ? ' class="active"' : '' ?>><?= e($g['label']) ?></a>
                        <ul class="drop">
                            <?php foreach ($g['cats'] as $gc): ?>
                                <li><a href="<?= e(url('views/all_products.php?cat=' . (int) $gc['cat_id'])) ?>"><?= e($gc['cat_name']) ?></a></li>
                            <?php endforeach; ?>
                            <li class="drop-all"><a href="<?= e(url('views/all_products.php?group=' . $gSlug)) ?>">Shop all <?= e($g['label']) ?> →</a></li>
                        </ul>
                    </li>
                <?php endforeach; ?>
                <li class="has-drop">
                    <a href="<?= e(url('views/all_products.php')) ?>"<?= ($isActive('all_products') && $curGroup === '') ? ' class="active"' : '' ?>>Shop All</a>
                    <div class="drop drop-mega">
                        <div>
                            <p class="drop-head">Categories</p>
                            <?php foreach ($navCats as $nc): ?>
                                <a href="<?= e(url('views/all_products.php?cat=' . (int) $nc['cat_id'])) ?>"><?= e($nc['cat_name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <div>
                            <p class="drop-head">Material</p>
                            <?php foreach ($navMats as $nm): ?>
                                <a href="<?= e(url('views/all_products.php?material=' . (int) $nm['material_id'])) ?>"><?= e($nm['material_name']) ?></a>
                            <?php endforeach; ?>
                            <p class="drop-head">Discover</p>
                            <a href="<?= e(url('views/new_arrivals.php')) ?>">New arrivals</a>
                            <a href="<?= e(url('views/best_sellers.php')) ?>">Best sellers</a>
                            <a class="drop-all" href="<?= e(url('views/all_products.php')) ?>">View all products →</a>
                        </div>
                    </div>
                </li>
            </ul>
        </nav>

        <div class="header-right">
            <form class="header-search" action="<?= e(url('views/search_results.php')) ?>" method="GET" role="search">
                <input type="search" name="user_query" placeholder="Search" value="<?= e($searchTerm) ?>" aria-label="Search products" maxlength="100">
                <button type="submit" aria-label="Search">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.8-4.8"/></svg>
                </button>
            </form>
            <button class="icon-btn search-toggle" type="button" aria-label="Search" aria-controls="search-panel"
                    onclick="document.getElementById('search-panel').classList.toggle('is-open'); var i=document.getElementById('search-input'); if(i) i.focus();">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.8-4.8"/></svg>
            </button>

            <!-- Account -->
            <div class="hdr-pop account-menu" data-pop>
                <button class="icon-btn" type="button" aria-label="<?= is_logged_in() ? 'My account' : 'Sign in or create account' ?>" aria-haspopup="true" aria-expanded="false" data-pop-toggle>
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4.5 21c.8-4 3.8-6.5 7.5-6.5s6.7 2.5 7.5 6.5"/></svg>
                </button>
                <div class="pop-panel account-panel" role="menu">
                    <?php if (is_logged_in()): ?>
                        <p class="pop-hello">Hello, <strong><?= e(explode(' ', $_SESSION['customer_name'])[0]) ?></strong></p>
                        <a role="menuitem" href="<?= e(url('views/account/my_account.php')) ?>">My account</a>
                        <a role="menuitem" href="<?= e(url('views/account/edit_account.php')) ?>">Edit profile</a>
                        <a role="menuitem" href="<?= e(url('views/account/change_pass.php')) ?>">Change password</a>
                        <?php if (is_admin()): ?><a role="menuitem" href="<?= e(url('views/admin/dashboard.php')) ?>">Admin dashboard</a><?php endif; ?>
                        <a role="menuitem" class="pop-signout" href="<?= e(url('logout.php')) ?>">Sign out</a>
                    <?php else: ?>
                        <p class="pop-hello">Welcome to Janet Green</p>
                        <a class="btn btn-block" href="<?= e(url('views/login.php')) ?>">Sign in</a>
                        <a class="btn btn-outline btn-block" href="<?= e(url('views/login.php#create-account')) ?>">Create account</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Shopping bag + mini-cart -->
            <div class="hdr-pop bag-menu<?= $openBag ? ' is-open' : '' ?>" data-pop>
                <button class="icon-btn bag-btn" type="button" aria-label="Shopping bag, <?= (int) $cartCount ?> items" aria-haspopup="true" aria-expanded="<?= $openBag ? 'true' : 'false' ?>" data-pop-toggle>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 8.5h14l-1 12.5H6z"/><path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/></svg>
                    <?php if ($cartCount > 0): ?><span class="bag-count"><?= (int) $cartCount ?></span><?php endif; ?>
                </button>
                <div class="pop-panel minicart" role="dialog" aria-label="My bag">
                    <div class="minicart-head">
                        <strong>My bag (<?= (int) $cartCount ?>)</strong>
                        <?php if ($cartItems): ?><strong><?= e(money($cartTotal)) ?></strong><?php endif; ?>
                        <button type="button" class="minicart-close" aria-label="Close" data-pop-close>&times;</button>
                    </div>
                    <?php if (!$cartItems): ?>
                        <p class="minicart-empty">Your bag is empty.</p>
                        <a class="btn btn-block" href="<?= e(url('views/all_products.php')) ?>">Start shopping</a>
                    <?php else: ?>
                        <div class="minicart-items">
                            <?php foreach (array_slice($cartItems, 0, 3) as $ci): ?>
                                <a class="minicart-item" href="<?= e(url('views/single_product.php?pro_id=' . (int) $ci['p_id'])) ?>">
                                    <img src="<?= e(product_image_url($ci['product_image'])) ?>" alt="">
                                    <span>
                                        <strong><?= e($ci['product_title']) ?></strong>
                                        <small>Qty: <?= (int) $ci['qty'] ?></small>
                                        <em><?= e(money($ci['line_total'])) ?></em>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                            <?php if (count($cartItems) > 3): ?>
                                <p class="minicart-more">+ <?= count($cartItems) - 3 ?> more item<?= count($cartItems) - 3 === 1 ? '' : 's' ?> in your bag</p>
                            <?php endif; ?>
                        </div>
                        <a class="btn btn-block btn-square" href="<?= e(url('views/checkout.php')) ?>">Checkout</a>
                        <a class="btn btn-outline btn-block btn-square" href="<?= e(url('views/cart.php')) ?>">View shopping bag</a>
                    <?php endif; ?>
                </div>
            </div>

            <button class="icon-btn menu-toggle" type="button" aria-label="Open menu" onclick="document.body.classList.toggle('nav-open')">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 7h18M3 12h18M3 17h18"/></svg>
            </button>
        </div>
    </div>

    <div class="search-panel <?= $onSearch ? 'is-open' : '' ?>" id="search-panel">
        <form class="container search" action="<?= e(url('views/search_results.php')) ?>" method="GET" role="search">
            <input id="search-input" type="search" name="user_query" placeholder="Search pegs, cutlery, brooms, ceramic…" value="<?= e($searchTerm) ?>" aria-label="Search products" maxlength="100">
            <button type="submit" class="btn">Search</button>
        </form>
    </div>

    <?php if (is_admin() && $isActive('/admin/')): ?>
    <nav class="admin-nav" aria-label="Admin">
        <div class="container">
            <a href="<?= e(url('views/admin/dashboard.php')) ?>"<?= $navActive('dashboard.php') ?>>Dashboard</a>
            <a href="<?= e(url('views/admin/products.php')) ?>"<?= $navActive('products.php') ?>>Products</a>
            <a href="<?= e(url('views/admin/product.php')) ?>"<?= $navActive('/product.php') ?>>+ Add Product</a>
            <a href="<?= e(url('views/admin/category.php')) ?>"<?= $navActive('category.php') ?>>Categories</a>
            <a href="<?= e(url('views/admin/material.php')) ?>"<?= $navActive('material.php') ?>>Materials</a>
            <a href="<?= e(url('views/admin/orders.php')) ?>"<?= $navActive('order') ?>>Orders</a>
            <a href="<?= e(url('views/admin/customers.php')) ?>"<?= $navActive('customers.php') ?>>Customers</a>
        </div>
    </nav>
    <?php endif; ?>
</header>

<main class="container page">
    <?php if ($flashOk): ?><div class="alert alert-success" role="status"><?= e($flashOk) ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="alert alert-error" role="alert"><?= e($flashErr) ?></div><?php endif; ?>
