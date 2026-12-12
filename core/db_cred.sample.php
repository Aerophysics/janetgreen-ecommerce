<?php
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
define('DELIVERY_FEE', 25.00);          // flat delivery fee within Accra (GHS)
define('LOW_STOCK_THRESHOLD', 10);
define('STORE_PHONE', '+233 20 000 0000');
define('STORE_EMAIL', 'info@janetgreen.com');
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
