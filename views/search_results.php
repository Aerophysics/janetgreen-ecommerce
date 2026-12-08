<?php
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
