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
/** Product card. Expects $p (a product row with cat_name, material_name). */
$cardUrl = url('views/single_product.php?pro_id=' . (int) $p['product_id']);
?>
<article class="product-card">
    <a href="<?= e($cardUrl) ?>" class="card-img">
        <img src="<?= e(product_image_url($p['product_image'])) ?>" alt="<?= e($p['product_title']) ?>" loading="lazy">
        <?php if ((int) $p['product_stock'] < 1): ?>
            <span class="badge badge-out">Out of stock</span>
        <?php elseif ((int) $p['product_stock'] <= 5): ?>
            <span class="badge badge-low">Only <?= (int) $p['product_stock'] ?> left</span>
        <?php endif; ?>
    </a>
    <div class="card-body">
        <div class="card-row">
            <h3 class="card-title"><a href="<?= e($cardUrl) ?>"><?= e($p['product_title']) ?></a></h3>
            <span class="card-tag"><?= e($p['material_name']) ?></span>
        </div>
        <div class="card-row">
            <span class="price"><?= e(money($p['product_price'])) ?></span>
            <?php if ((int) $p['product_stock'] > 0): ?>
                <form action="<?= e(url('actions/add_to_cart_action.php')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <input type="hidden" name="qty" value="1">
                    <button type="submit" class="card-add" aria-label="Add <?= e($p['product_title']) ?> to cart" title="Add to cart">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    </button>
                </form>
            <?php else: ?>
                <a class="card-add muted-add" href="<?= e($cardUrl) ?>" aria-label="View <?= e($p['product_title']) ?>">↳</a>
            <?php endif; ?>
        </div>
    </div>
</article>
