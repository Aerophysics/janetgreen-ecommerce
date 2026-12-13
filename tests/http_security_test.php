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
 * End-to-end checks over HTTP: guest bags, session fixation, cookies, HSTS and forged proxy headers.
 * Run against the local copy or the live site:
 *   php tests/http_security_test.php                          (http://localhost/janetgreen)
 *   php tests/http_security_test.php https://janetgreen.org
 * Adds one item to a throwaway guest bag and removes it again. Exit code 0 = all passed.
 */
$base    = rtrim($argv[1] ?? 'http://localhost/janetgreen', '/');
$isHttps = str_starts_with($base, 'https://');
$product = (int) ($argv[2] ?? 25);
$failures = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok || $detail === '' ? '' : "  ($detail)") . PHP_EOL;
    if (!$ok) $failures++;
}

/** A tiny browser: keeps its own cookies. request() returns [status, headers(lowercase => [values]), body]. */
final class Browser
{
    public array $cookies = [];

    public function request(string $url, array $post = null, array $headers = []): array
    {
        $ch = curl_init($url);
        $sendHeaders = $headers;
        if ($this->cookies) {
            $sendHeaders[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        }
        $respHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => $sendHeaders,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
                if (strpos($line, ':') !== false) {
                    [$k, $v] = explode(':', $line, 2);
                    $respHeaders[strtolower(trim($k))][] = trim($v);
                }
                return strlen($line);
            },
        ]);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $body   = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        foreach ($respHeaders['set-cookie'] ?? [] as $c) {
            [$pair] = explode(';', $c, 2);
            [$k, $v] = array_map('trim', explode('=', $pair, 2) + [1 => '']);
            $this->cookies[$k] = $v;
        }
        return [$status, $respHeaders, $body];
    }
}

function set_cookie_line(array $headers, string $name): ?string
{
    foreach ($headers['set-cookie'] ?? [] as $c) {
        if (str_starts_with($c, $name . '=')) return $c;
    }
    return null;
}

function bag_titles(string $html): array
{
    preg_match_all('/class="bag-title"[^>]*>([^<]+)</', $html, $m);
    return array_map('trim', $m[1]);
}

echo "Target: $base\n";

// ---- Cookies and headers ------------------------------------------------------
echo "Cookies and headers\n";
$a = new Browser();
[$st, $h] = $a->request("$base/index.php");
$sess = set_cookie_line($h, 'JGPSESSID');
$bag  = set_cookie_line($h, 'JGBAG');
check('home page loads', $st === 200, "HTTP $st");
check('session cookie is HttpOnly', $sess !== null && stripos($sess, 'httponly') !== false, (string) $sess);
check('guest bag cookie set, HttpOnly, SameSite=Lax', $bag !== null && stripos($bag, 'httponly') !== false && stripos($bag, 'samesite=lax') !== false, (string) $bag);
if ($isHttps) {
    check('session cookie is Secure (HTTPS recognised)', $sess !== null && stripos($sess, 'secure') !== false, (string) $sess);
    check('guest bag cookie is Secure', $bag !== null && stripos($bag, 'secure') !== false, (string) $bag);
    check('HSTS header sent', isset($h['strict-transport-security']), 'missing');
    check('PHP page not cached by Cloudflare', !in_array(strtoupper($h['cf-cache-status'][0] ?? 'DYNAMIC'), ['HIT', 'STALE', 'REVALIDATED', 'UPDATING'], true), $h['cf-cache-status'][0] ?? '');
    [$st2, $h2] = (new Browser())->request(str_replace('https://', 'http://', $base) . '/');
    check('plain http redirects to https (301)', $st2 === 301 && str_starts_with($h2['location'][0] ?? '', 'https://'), "HTTP $st2");
} else {
    // Forged proxy headers on a direct request must not switch HTTPS on
    [, $hf] = (new Browser())->request("$base/index.php", null, [
        'X-JG-Proxy-Key: ' . str_repeat('x', 64), 'X-Forwarded-Proto: https', 'CF-Connecting-IP: 1.2.3.4',
    ]);
    check('forged proxy headers ignored (no HSTS)', !isset($hf['strict-transport-security']));
    $fs = set_cookie_line($hf, 'JGPSESSID');
    check('forged proxy headers ignored (cookie not Secure)', $fs === null || stripos($fs, 'secure') === false, (string) $fs);
}

// ---- Session fixation -------------------------------------------------------
echo "Session fixation\n";
$attacker = 'attackerchosen' . bin2hex(random_bytes(6));
$victim = new Browser();
$victim->cookies['JGPSESSID'] = $attacker;
[, $hv] = $victim->request("$base/index.php");
$issued = $victim->cookies['JGPSESSID'] ?? '';
check('server replaces a session ID it did not create', $issued !== '' && $issued !== $attacker, "kept $issued");
$again = new Browser();
$again->cookies['JGPSESSID'] = $attacker;
$again->request("$base/index.php");
check('the attacker\'s ID is refused again later', ($again->cookies['JGPSESSID'] ?? '') !== $attacker);

// ---- Separate guest bags ----------------------------------------------------
echo "Guest bags\n";
[$st, , $page] = $a->request("$base/views/single_product.php?pro_id=$product");
preg_match('/name="csrf_token" value="([^"]+)"/', $page, $m);
check('product page has a form token', isset($m[1]), "HTTP $st");
$add = $base . (str_contains($page, '/janetgreen/actions/') ? '/actions/add_to_cart_action.php' : '/actions/add_to_cart_action.php');
$a->request($add, ['csrf_token' => $m[1] ?? '', 'product_id' => $product, 'qty' => 1]);
[, , $bagA] = $a->request("$base/views/cart.php");
$titlesA = bag_titles($bagA);
check('shopper A sees the item they added', count($titlesA) === 1, implode(', ', $titlesA) ?: 'empty');

$b = new Browser();      // same network address, different browser
[, , $bagB] = $b->request("$base/views/cart.php");
check('shopper B on the same network sees an empty bag', bag_titles($bagB) === [], implode(', ', bag_titles($bagB)));

// Clean up: A removes the item
preg_match('/id="remove-one-' . $product . '"[^>]*>\s*<input type="hidden" name="csrf_token" value="([^"]+)"/', $bagA, $rm);
$a->request("$base/actions/remove_from_cart_action.php", ['csrf_token' => $rm[1] ?? ($m[1] ?? ''), 'product_id' => $product]);
[, , $bagA2] = $a->request("$base/views/cart.php");
check('shopper A can remove it again (clean-up)', bag_titles($bagA2) === [], implode(', ', bag_titles($bagA2)));

echo $failures === 0 ? "All HTTP security tests passed.\n" : "$failures HTTP security test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
