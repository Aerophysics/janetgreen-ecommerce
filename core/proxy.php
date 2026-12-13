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
 * proxy.php — trusts Cloudflare's forwarded details only when they carry our secret key.
 *
 * janetgreen.org reaches the school server through the janetgreen Cloudflare Worker (deploy/worker/),
 * which adds  X-JG-Proxy-Key: <secret>  to every request it forwards. When that key matches
 * JG_PROXY_SECRET (core/proxy_cred.php, git-ignored), the request really came through our Worker,
 * so we can believe:
 *   - X-JG-Client-IP (or CF-Connecting-IP) → the visitor's real address (login lockouts, logs)
 *   - X-JG-Proto (or X-Forwarded-Proto)     → whether the visitor used HTTPS (Secure cookies, HSTS)
 *   - X-JG-Host                              → the public domain, so links are built from the domain root
 *                                              (only janetgreen.org / www, as set in PUBLIC_HOST)
 * Anyone else — another Cloudflare customer, or a direct visit to the server — can set the same
 * headers, but not the key, so for them nothing changes. Loaded from core.php before the session starts.
 */

/**
 * Returns $server with REMOTE_ADDR / HTTPS updated when the proxy key matches; otherwise unchanged.
 * Pure function (no globals), so tests can call it directly.
 */
function jg_apply_proxy(array $server, string $secret): array
{
    if (strlen($secret) < 32) {
        return $server;                       // no secret configured (or too weak): trust nothing
    }
    $sent = $server['HTTP_X_JG_PROXY_KEY'] ?? null;
    if (!is_string($sent) || !hash_equals($secret, $sent)) {
        return $server;
    }

    $ip = trim((string) ($server['HTTP_X_JG_CLIENT_IP'] ?? $server['HTTP_CF_CONNECTING_IP'] ?? ''));
    if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
        $server['JG_PROXY_PEER'] = $server['REMOTE_ADDR'] ?? '';   // the Cloudflare address, for logs
        $server['REMOTE_ADDR']   = $ip;
    }
    $proto = $server['HTTP_X_JG_PROTO'] ?? $server['HTTP_X_FORWARDED_PROTO'] ?? '';
    if (strtolower((string) $proto) === 'https') {
        $server['HTTPS'] = 'on';
    }
    $host = strtolower(trim((string) ($server['HTTP_X_JG_HOST'] ?? '')));
    $public = defined('PUBLIC_HOST') ? strtolower((string) PUBLIC_HOST) : '';
    if ($public !== '' && ($host === $public || $host === 'www.' . $public)) {
        $server['HTTP_HOST'] = $host;     // links and redirects use the public domain, not the server's name
    }
    $server['JG_PROXIED'] = '1';
    // The key has done its job: don't leave it where code or logs could print it.
    unset($server['HTTP_X_JG_PROXY_KEY']);
    return $server;
}

$credFile = __DIR__ . '/proxy_cred.php';
if (is_file($credFile)) {
    require_once $credFile;
}
if (PHP_SAPI !== 'cli' && defined('JG_PROXY_SECRET')) {
    $_SERVER = jg_apply_proxy($_SERVER, (string) JG_PROXY_SECRET);
}
unset($credFile);
