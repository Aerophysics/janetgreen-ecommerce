<?php
/** Photo credits: required by the Creative Commons (CC BY) licences of some sample photos. */
require_once __DIR__ . '/../core/core.php';
$pageTitle = 'Photo credits';
require __DIR__ . '/layout/header.php';
?>

<section class="page-hero">
    <div>
        <span class="eyebrow-dark">About our images</span>
        <h1 class="display"><?= fancy('Photo credits') ?></h1>
    </div>
    <p class="muted">Some photos on this site are free stock images used under their licences until our own product photography is ready.</p>
</section>

<section class="credits-panel">
    <?php include __DIR__ . '/partials/photo_credits.php'; ?>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
