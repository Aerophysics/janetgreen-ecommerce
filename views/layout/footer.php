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
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-panel">
            <div class="footer-grid">
                <div class="footer-about">
                    <a href="<?= e(url('index.php')) ?>" class="footer-brand">
                        <img src="<?= e(url('images/logo-mark.png')) ?>" alt="" width="44" height="44">
                        <span>Janet Green</span>
                    </a>
                    <p>Household goods and general merchandise for every home in Ghana — pegs, cutlery, brooms, dustpans, knives, chopping boards, plates and more.</p>
                </div>
                <div>
                    <h4>Shop</h4>
                    <ul>
                        <li><a href="<?= e(url('views/all_products.php')) ?>">All products</a></li>
                        <li><a href="<?= e(url('views/new_arrivals.php')) ?>">New arrivals</a></li>
                        <li><a href="<?= e(url('views/best_sellers.php')) ?>">Best sellers</a></li>
                        <li><a href="<?= e(url('views/cart.php')) ?>">My cart</a></li>
                        <li><a href="<?= e(url('views/account/my_account.php')) ?>">My orders</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Help centre</h4>
                    <ul>
                        <li><a href="<?= e(url('views/policies.php#pickup')) ?>">Pickup</a></li>
                        <li><a href="<?= e(url('views/policies.php#privacy')) ?>">Privacy policy</a></li>
                        <li><a href="<?= e(url('views/policies.php#terms')) ?>">Terms of sale</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Contact</h4>
                    <ul>
                        <li><a href="tel:<?= e(preg_replace('/\s+/', '', STORE_PHONE)) ?>"><?= e(STORE_PHONE) ?></a></li>
                        <li><!--email_off--><a href="mailto:<?= e(STORE_EMAIL) ?>"><?= e(STORE_EMAIL) ?></a><!--/email_off--></li>
                        <li><?= e(STORE_ADDRESS) ?></li>
                    </ul>
                </div>
            </div>
            <div class="footer-word" aria-hidden="true"><?= fancy('Janet Green') ?></div>
            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> Janet Green Plastic Ventures. All rights reserved.</span>
                <span>Secure payments by Paystack</span>
            </div>
        </div>
    </div>
</footer>

<script src="<?= e(url('js/validate.js') . '?v=' . filemtime(__DIR__ . '/../../js/validate.js')) ?>"></script>
<script src="<?= e(url('js/cart.js') . '?v=' . filemtime(__DIR__ . '/../../js/cart.js')) ?>"></script>
</body>
</html>
