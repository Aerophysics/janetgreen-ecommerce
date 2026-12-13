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
/** Photo panel shown beside the sign-in and register forms. */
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
