<?php
/*
 * AI Declaration (Core)
 * Your contribution: 60%
 *     I handled the security requirements (separate guest bags, safe sessions, HTTPS), and hosting on
 *     the server and the domain.
 *     Why I did this myself: I had to decide what the site must protect and where it runs.
 * AI contribution: 40% (Claude by Anthropic, through Claude Code)
 *     AI drafted the session, security header and proxy-trust code from my instructions.
 *     Why AI: security code is easy to get subtly wrong, so AI helped apply well-known safe patterns.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Copy this file to core/db_cred.php and fill in your own values.
 * core/db_cred.php is listed in .gitignore — never commit real keys.
 */

// ---- Database -------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'janetgreen');

// ---- Paystack (https://dashboard.paystack.com/#/settings/developers) --
define('PAYSTACK_PUBLIC_KEY', 'pk_test_PASTE_YOUR_PUBLIC_KEY_HERE');
define('PAYSTACK_SECRET_KEY', 'sk_test_PASTE_YOUR_SECRET_KEY_HERE');

// ---- Store settings --------------------------------------------------
define('APP_NAME', 'Janet Green Plastic Ventures');
define('APP_CURRENCY', 'GHS');
define('LOW_STOCK_THRESHOLD', 10);
define('STORE_PHONE', '0532624957');
define('STORE_EMAIL', 'aerophysics20@gmail.com');
define('STORE_ADDRESS', 'Accra, Ghana');

// ---- Email (order confirmations via PHP mail()) ----------------------
define('MAIL_ENABLED', false);
define('MAIL_FROM', 'no-reply@janetgreen.com');

// ---- Environment -----------------------------------------------------
define('APP_DEBUG', true);              // set to false on the live server
// Leave empty to auto-detect. On a live server at the domain root use '/'.
define('BASE_URL_OVERRIDE', '');
// Full public address of the site, used in e-mailed links (password reset).
// Scheme + domain only, no folder. Leave empty on localhost; live e.g. 'https://www.yourdomain.com'.
define('APP_URL', '');
// Public domain that serves the shop at its root through a proxy/tunnel, e.g. 'janetgreen.org'.
// Leave empty when the site is reached directly.
define('PUBLIC_HOST', '');
