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
$pageTitle = 'Pickup, Terms & Privacy';
require __DIR__ . '/layout/header.php';
?>

<section class="page-hero">
    <div>
        <span class="eyebrow-dark">Help centre</span>
        <h1 class="display"><?= fancy('Pickup, Terms') ?><br>&amp; Privacy</h1>
    </div>
    <div>
        <p class="muted">Everything you need to know about getting your order, our terms of sale and how we look after your information.</p>
        <p class="muted small">Last updated <?= date('F Y') ?>. Written to follow Ghana's Electronic Transactions Act, 2008 (Act 772) and Data Protection Act, 2012 (Act 843).</p>
    </div>
</section>

<nav class="policy-jump" aria-label="On this page">
    <a href="#pickup">Pickup</a>
    <a href="#privacy">Privacy policy</a>
    <a href="#terms">Terms of sale</a>
</nav>

<div class="policy-grid">
    <article class="policy-card" id="pickup">
        <span class="policy-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 10h16l-1-5H5zM5 10v10h14V10M10 20v-5h4v5"/></svg></span>
        <h2>Pickup</h2>
        <ul>
            <li><strong>Pickup only:</strong> we do not deliver. All orders are collected free of charge from our shop at <?= e(STORE_ADDRESS) ?>.</li>
            <li><strong>When:</strong> orders are usually ready within 1 working day. We call you on the number you gave at checkout when it is ready.</li>
            <li><strong>Collecting:</strong> bring your order number (on your invoice). Someone else can collect for you with the order number and your name.</li>
        </ul>
    </article>


    <article class="policy-card" id="privacy">
        <span class="policy-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="m9 12 2 2 4-4"/></svg></span>
        <h2>Your Privacy Matters</h2>
        <p class="policy-intro">We respect your privacy and are committed to keeping your personal information safe. Here’s how we collect, use, and protect your data when you shop with Janet Green Plastic Ventures.</p>

        <h3>Information We Collect</h3>
        <p>We only collect the information necessary to serve you, including your name, email address, phone number, and city (if you create an account). This information helps us process your orders, provide updates, and ensure a smooth shopping experience.</p>

        <h3>Secure Payments</h3>
        <p>All payments are securely processed through Paystack, a PCI-DSS-compliant payment provider. Your card details, CVV, and Mobile Money PIN are handled directly by Paystack. We never access or store this sensitive payment information.</p>

        <h3>Account Security</h3>
        <p>Your account passwords are protected using bcrypt encryption technology, which converts them into secure, one-way hashes. This means your original password cannot be viewed by our team.</p>

        <h3>Your Information Stays Yours</h3>
        <p>We do not sell your personal information or share it with third parties for advertising or marketing purposes. Your information is used strictly to provide and improve our services.</p>

        <h3>Your Privacy, Your Control</h3>
        <p>You can view, update, or permanently delete your account through the My Account section of our website. Certain order records may be retained in accordance with applicable tax and accounting requirements.</p>

        <h3>Cookies</h3>
        <p>We use essential session cookies to keep you signed in and remember items in your shopping cart. We do not use advertising or third-party tracking cookies.</p>
    </article>

    <article class="policy-card" id="terms">
        <span class="policy-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/></svg></span>
        <h2>Terms of Sale</h2>
        <p class="policy-intro">By placing an order with Janet Green Plastic Ventures, you agree to the following terms and conditions.</p>

        <h3>Pricing &amp; Currency</h3>
        <p>All prices are listed in Ghana Cedis (GHS) and include applicable taxes. The price displayed at checkout is the amount payable for your order.</p>

        <h3>Order Confirmation &amp; Payment</h3>
        <p>Your order is confirmed once your payment has been successfully processed and verified through Paystack. You will receive confirmation once your payment is approved.</p>

        <h3>Returns &amp; Exchanges</h3>
        <p>Please carefully review your order before completing your purchase. We currently do not accept returns or exchanges for change of mind. However, this does not affect any rights you may have under applicable consumer protection laws.</p>

        <h3>Product Availability</h3>
        <p>In the event that an item becomes unavailable after payment, we will contact you to discuss a suitable replacement or arrange a full refund.</p>

        <h3>Questions &amp; Customer Support</h3>
        <p>Need assistance or have a concern about your order? We’re happy to help.</p>
        <ul>
            <li>Phone: <a href="tel:<?= e(preg_replace('/\s+/', '', STORE_PHONE)) ?>"><?= e(STORE_PHONE) ?></a></li>
            <li>Email: <!--email_off--><a href="mailto:<?= e(STORE_EMAIL) ?>"><?= e(STORE_EMAIL) ?></a><!--/email_off--></li>
        </ul>
    </article>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
