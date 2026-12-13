<?php
/**
 * Copy to core/proxy_cred.php on the live server (that file is git-ignored) and put the same value in the
 * Cloudflare Transform Rule that adds the X-JG-Proxy-Key request header for janetgreen.org.
 * Make a new random secret with:   php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
 * At least 32 characters; shorter values are ignored and nothing is trusted.
 */
define('JG_PROXY_SECRET', 'PASTE_A_LONG_RANDOM_SECRET_HERE');
