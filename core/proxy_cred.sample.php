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
 * Copy to core/proxy_cred.php on the live server (that file is git-ignored) and put the same value in the
 * Cloudflare Transform Rule that adds the X-JG-Proxy-Key request header for janetgreen.org.
 * Make a new random secret with:   php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
 * At least 32 characters; shorter values are ignored and nothing is trusted.
 */
define('JG_PROXY_SECRET', 'PASTE_A_LONG_RANDOM_SECRET_HERE');
