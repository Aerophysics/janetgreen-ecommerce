<?php
require_once __DIR__ . '/../core/core.php';
$pageTitle = 'Delivery, Terms & Privacy';
require __DIR__ . '/layout/header.php';
?>

<section class="page-hero">
    <div>
        <span class="eyebrow-dark">Help centre</span>
        <h1 class="display"><?= fancy('Delivery, Terms') ?><br>&amp; Privacy</h1>
    </div>
    <div>
        <p class="muted">Everything you need to know about getting your order, our terms of sale and how we look after your information.</p>
        <p class="muted small">Last updated <?= date('F Y') ?>. Written to follow Ghana's Electronic Transactions Act, 2008 (Act 772) and Data Protection Act, 2012 (Act 843).</p>
    </div>
</section>

<nav class="policy-jump" aria-label="On this page">
    <a href="#delivery">Delivery &amp; pickup</a>
    <a href="#privacy">Privacy policy</a>
    <a href="#terms">Terms of sale</a>
</nav>

<div class="policy-grid">
    <article class="policy-card" id="delivery">
        <span class="policy-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg></span>
        <h2>Delivery &amp; pickup</h2>
        <ul>
            <li><strong>Pickup:</strong> free from our shop at <?= e(STORE_ADDRESS) ?>. We call you when your order is ready.</li>
            <li><strong>Delivery within Accra:</strong> flat fee of <?= e(money(DELIVERY_FEE)) ?>, usually within 1–2 working days.</li>
            <li><strong>Outside Accra:</strong> call <?= e(STORE_PHONE) ?> and we will arrange transport at cost.</li>
        </ul>
    </article>


    <article class="policy-card" id="privacy">
        <span class="policy-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="m9 12 2 2 4-4"/></svg></span>
        <h2>Privacy policy</h2>
        <ul>
            <li><strong>What we collect:</strong> your name, email, phone number, city and delivery address — only what we need to process and deliver orders.</li>
            <li><strong>Payments:</strong> handled entirely by Paystack (PCI-DSS certified). We never see or store your card number, CVV or Mobile Money PIN.</li>
            <li><strong>Passwords</strong> are stored as one-way bcrypt hashes — no one at Janet Green can read them.</li>
            <li><strong>We do not sell or share</strong> your data with third parties for marketing.</li>
            <li><strong>Your rights:</strong> view, edit or permanently delete your account at any time from My Account. Order records are kept anonymously for tax and accounting.</li>
            <li>One session cookie keeps you logged in and remembers your cart. No advertising or tracking cookies.</li>
        </ul>
    </article>

    <article class="policy-card" id="terms">
        <span class="policy-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/></svg></span>
        <h2>Terms of sale</h2>
        <ul>
            <li>Prices are in Ghana Cedis (GHS) and include applicable taxes.</li>
            <li>An order is confirmed only after your payment has been verified with Paystack.</li>
            <li><strong>All sales are final.</strong> We do not accept returns or exchanges, so please check your items when you collect them or when they are delivered.</li>
            <li>If an item becomes unavailable after you pay, we will contact you to offer a replacement or a full refund.</li>
            <li>Questions or complaints: <a href="tel:<?= e(preg_replace('/\s+/', '', STORE_PHONE)) ?>"><?= e(STORE_PHONE) ?></a> · <!--email_off--><a href="mailto:<?= e(STORE_EMAIL) ?>"><?= e(STORE_EMAIL) ?></a><!--/email_off-->.</li>
        </ul>
    </article>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
