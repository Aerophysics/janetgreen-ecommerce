<?php /** Photo panel shown beside the sign-in and register forms. */
$authPhoto = is_file(__DIR__ . '/../../images/intro.jpg') ? url('images/intro.jpg') : url('images/logo-full.jpg');
?>
<aside class="auth-panel" style="background-image:url('<?= e($authPhoto) ?>')">
    <a class="auth-panel-brand" href="<?= e(url('index.php')) ?>">
        <img src="<?= e(url('images/logo-mark.png')) ?>" alt="" width="40" height="40">
        <span>Janet Green</span>
    </a>
    <div class="auth-panel-text">
        <p class="auth-panel-title"><?= fancy('Everyday essentials,') ?><br>ready for pickup in Accra.</p>
        <ul>
            <li>Pay securely with Mobile Money or card</li>
            <li>Free pickup from our shop in Accra</li>
            <li>Track every order from your account</li>
        </ul>
    </div>
</aside>
