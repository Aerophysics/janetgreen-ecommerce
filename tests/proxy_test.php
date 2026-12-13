<?php
/*
 * AI Declaration (Tests)
 * Your contribution: 40%
 *     I handled deciding what must be proven (separate bags, Secure cookies, forged headers) and
 *     running the tests.
 *     Why I did this myself: I needed evidence that the live site behaves safely.
 * AI contribution: 60% (Claude by Anthropic, through Claude Code)
 *     AI drafted the automated test scripts from my instructions.
 *     Why AI: to write many test cases quickly and cover edge cases.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Unit tests for the Cloudflare proxy trust rule (core/proxy.php).
 * Run:  php tests/proxy_test.php      (exit code 0 = all passed)
 */
require __DIR__ . '/../core/proxy.php';

$secret = str_repeat('k', 16) . bin2hex(random_bytes(16));      // 48 characters
$base = [
    'REMOTE_ADDR'            => '172.70.1.2',                       // a Cloudflare edge address
    'HTTP_CF_CONNECTING_IP'  => '41.79.97.5',
    'HTTP_X_FORWARDED_PROTO' => 'https',
];
$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . PHP_EOL;
    if (!$ok) $failures++;
}

echo "Proxy trust rule\n";

// 1. Right secret: visitor IP and HTTPS are taken from Cloudflare's headers
$s = jg_apply_proxy($base + ['HTTP_X_JG_PROXY_KEY' => $secret], $secret);
check('right secret: REMOTE_ADDR becomes the visitor IP', $s['REMOTE_ADDR'] === '41.79.97.5');
check('right secret: HTTPS is on', ($s['HTTPS'] ?? '') === 'on');
check('right secret: Cloudflare peer kept for logs', ($s['JG_PROXY_PEER'] ?? '') === '172.70.1.2');
check('right secret: key removed from $_SERVER', !isset($s['HTTP_X_JG_PROXY_KEY']));

// 2. Wrong secret: nothing changes
$s = jg_apply_proxy($base + ['HTTP_X_JG_PROXY_KEY' => $secret . 'x'], $secret);
check('wrong secret: REMOTE_ADDR unchanged', $s['REMOTE_ADDR'] === '172.70.1.2');
check('wrong secret: HTTPS not set', !isset($s['HTTPS']));

// 3. Missing secret header: nothing changes
$s = jg_apply_proxy($base, $secret);
check('missing key: REMOTE_ADDR unchanged', $s['REMOTE_ADDR'] === '172.70.1.2');
check('missing key: HTTPS not set', !isset($s['HTTPS']));

// 4. Forged IP: an attacker sends a fake CF-Connecting-IP without the key
$forged = ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4', 'HTTP_X_FORWARDED_PROTO' => 'https'];
$s = jg_apply_proxy($forged, $secret);
check('forged IP without key: ignored', $s['REMOTE_ADDR'] === '203.0.113.9');

// 5. Right key but a malformed IP: the IP is not used, HTTPS still is
$s = jg_apply_proxy(['REMOTE_ADDR' => '172.70.1.2', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4, 5.6.7.8',
                     'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_JG_PROXY_KEY' => $secret], $secret);
check('right key, malformed IP: REMOTE_ADDR unchanged', $s['REMOTE_ADDR'] === '172.70.1.2');
check('right key, malformed IP: HTTPS still on', ($s['HTTPS'] ?? '') === 'on');

// 6. IPv6 visitor
$s = jg_apply_proxy(['REMOTE_ADDR' => '2a06:98c0::1', 'HTTP_CF_CONNECTING_IP' => '2c0f:2a80::1',
                     'HTTP_X_JG_PROXY_KEY' => $secret], $secret);
check('IPv6 visitor accepted', $s['REMOTE_ADDR'] === '2c0f:2a80::1');

// 7. Visitor on plain http: HTTPS stays off
$s = jg_apply_proxy(['HTTP_X_FORWARDED_PROTO' => 'http', 'HTTP_X_JG_PROXY_KEY' => $secret] + $base, $secret);
check('X-Forwarded-Proto http: HTTPS not set', !isset($s['HTTPS']));

// 8. No secret configured, or one too short: trust nothing, even a matching header
$s = jg_apply_proxy($base + ['HTTP_X_JG_PROXY_KEY' => ''], '');
check('empty secret: nothing trusted', $s['REMOTE_ADDR'] === '172.70.1.2' && !isset($s['HTTPS']));
$short = 'short-secret';
$s = jg_apply_proxy($base + ['HTTP_X_JG_PROXY_KEY' => $short], $short);
check('secret under 32 characters: nothing trusted', $s['REMOTE_ADDR'] === '172.70.1.2' && !isset($s['HTTPS']));

// 9. Key sent as an array (header injection attempt) is rejected
$s = jg_apply_proxy($base + ['HTTP_X_JG_PROXY_KEY' => [$secret]], $secret);
check('non-string key rejected', $s['REMOTE_ADDR'] === '172.70.1.2');

// 10. Worker headers: X-JG-Client-IP / X-JG-Proto / X-JG-Host win over Cloudflare's
define('PUBLIC_HOST', 'janetgreen.org');
$w = ['REMOTE_ADDR' => '104.28.1.1', 'HTTP_HOST' => 'origin.janetgreen.org:442', 'HTTP_CF_CONNECTING_IP' => '104.28.9.9',
      'HTTP_X_JG_CLIENT_IP' => '41.79.97.5', 'HTTP_X_JG_PROTO' => 'https', 'HTTP_X_JG_HOST' => 'janetgreen.org'];
$s = jg_apply_proxy($w + ['HTTP_X_JG_PROXY_KEY' => $secret], $secret);
check('worker: visitor IP from X-JG-Client-IP', $s['REMOTE_ADDR'] === '41.79.97.5');
check('worker: HTTPS from X-JG-Proto', ($s['HTTPS'] ?? '') === 'on');
check('worker: HTTP_HOST becomes the public domain', $s['HTTP_HOST'] === 'janetgreen.org');
$s = jg_apply_proxy(['HTTP_X_JG_HOST' => 'www.janetgreen.org'] + $w + ['HTTP_X_JG_PROXY_KEY' => $secret], $secret);
check('worker: www host accepted', $s['HTTP_HOST'] === 'www.janetgreen.org');
$s = jg_apply_proxy(['HTTP_X_JG_HOST' => 'evil.example'] + $w + ['HTTP_X_JG_PROXY_KEY' => $secret], $secret);
check('worker: other host names ignored', $s['HTTP_HOST'] === 'origin.janetgreen.org:442');
$s = jg_apply_proxy($w + ['HTTP_X_JG_PROXY_KEY' => 'wrong'], $secret);
check('worker headers without the right key: all ignored', $s['REMOTE_ADDR'] === '104.28.1.1' && $s['HTTP_HOST'] === 'origin.janetgreen.org:442' && !isset($s['HTTPS']));

echo $failures === 0 ? "All proxy tests passed.\n" : "$failures proxy test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
