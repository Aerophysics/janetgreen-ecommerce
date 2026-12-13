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

$query     = mb_substr(clean($_GET['user_query'] ?? ''), 0, 100);
$results   = (new ProductController())->searchProducts($query);
$pageTitle = $query !== '' ? 'Search: ' . $query : 'Search';

require __DIR__ . '/layout/header.php';
?>

<h1 class="page-title">
    <?php if ($query === ''): ?>Search products<?php else: ?>Results for “<?= e($query) ?>”<?php endif; ?>
</h1>
<p class="muted"><?= count($results) ?> product<?= count($results) === 1 ? '' : 's' ?> found</p>

<?php if (!$results): ?>
    <div class="empty">
        <p>No products found<?= $query !== '' ? ' for “' . e($query) . '”' : '' ?>.</p>
        <p>Try a simpler word like <a href="?user_query=broom">broom</a>, <a href="?user_query=pegs">pegs</a> or <a href="?user_query=ceramic">ceramic</a>.</p>
    </div>
<?php else: ?>
    <div class="grid products-grid"><?php foreach ($results as $p) { include __DIR__ . '/partials/product_card.php'; } ?></div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
