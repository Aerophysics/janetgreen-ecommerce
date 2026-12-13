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
// Unit tests for the janetgreen Worker. Run:  cd deploy/worker && node --test
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { handle, isUnsafePath, makeRewriter, rewriteCookie, config, originHeaders, originReferer } from '../src/index.js';

const ENV = { JG_PROXY_KEY: 'k'.repeat(64) };
const cfg = config(ENV);

/** A fake server: records every call and answers with the given responses in turn. */
function stub(...responses) {
  const calls = [];
  const fn = async (url, init) => {
    calls.push({ url, init });
    const r = responses[Math.min(calls.length - 1, responses.length - 1)];
    if (r instanceof Error) throw r;
    return typeof r === 'function' ? r(url, init) : r.clone();
  };
  fn.calls = calls;
  return fn;
}
const html = (body, headers = {}) => new Response(body, { status: 200, headers: { 'Content-Type': 'text/html; charset=UTF-8', ...headers } });
const req = (url, init = {}) => new Request(url, { ...init, headers: { 'CF-Connecting-IP': '41.79.97.5', ...(init.headers || {}) } });

test('http is redirected to https with 301', async () => {
  const r = await handle(req('http://janetgreen.org/views/cart.php?x=1'), ENV, stub(html('x')));
  assert.equal(r.status, 301);
  assert.equal(r.headers.get('location'), 'https://janetgreen.org/views/cart.php?x=1');
});

test('root path maps to the shop folder on the first server address', async () => {
  const f = stub(html('<a href="/~andrew.quarcoo/janetgreen/views/cart.php">Bag</a>'));
  await handle(req('https://janetgreen.org/views/all_products.php?cat=3'), ENV, f);
  assert.equal(f.calls[0].url, 'http://origin.janetgreen.org:442/~andrew.quarcoo/janetgreen/views/all_products.php?cat=3');
});

test('dot-dot paths are resolved inside the site and can never leave the shop folder', async () => {
  for (const p of ['/%2e%2e/%2e%2e/etc/passwd', '/../../core/db_cred.php', '/views/../../../x']) {
    const f = stub(html('x'));
    await handle(req('https://janetgreen.org' + p), ENV, f);
    assert.ok(f.calls[0].url.startsWith('http://origin.janetgreen.org:442/~andrew.quarcoo/janetgreen/'), f.calls[0].url);
    assert.ok(!f.calls[0].url.includes('..'), f.calls[0].url);
  }
});

test('path tricks are refused with 400 and never reach the server', async () => {
  for (const p of ['/..%2f..%2fetc/passwd', '/views/%00.php', '/a%5c..%5cb', '/views/%zz']) {
    const f = stub(html('x'));
    const r = await handle(req('https://janetgreen.org' + p), ENV, f);
    assert.equal(r.status, 400, p);
    assert.equal(f.calls.length, 0, p);
  }
  assert.equal(isUnsafePath('https://janetgreen.org/views/cart.php'), false);
  assert.equal(isUnsafePath('https://janetgreen.org/a\\b'), true);
});

test('visitor-sent X-JG-* and X-Forwarded-* headers are removed; trusted ones added', async () => {
  const f = stub(html('x'));
  await handle(req('https://janetgreen.org/', { headers: {
    'X-JG-Proxy-Key': 'forged', 'X-JG-Client-IP': '1.2.3.4', 'X-Forwarded-For': '1.2.3.4', 'X-Forwarded-Proto': 'http', 'Cookie': 'JGPSESSID=abc',
  } }), ENV, f);
  const h = f.calls[0].init.headers;
  assert.equal(h.get('x-jg-proxy-key'), ENV.JG_PROXY_KEY);
  assert.equal(h.get('x-jg-client-ip'), '41.79.97.5');
  assert.equal(h.get('x-jg-proto'), 'https');
  assert.equal(h.get('x-jg-host'), 'janetgreen.org');
  assert.equal(h.get('x-forwarded-for'), null);
  assert.equal(h.get('x-forwarded-proto'), null);
  assert.equal(h.get('cookie'), 'JGPSESSID=abc');
});

test('links, forms and redirects that mention the server folder are rewritten to the domain', async () => {
  const page = '<a href="/~andrew.quarcoo/janetgreen/">Home</a><a href="/~andrew.quarcoo/janetgreen">Home2</a>'
    + '<link href="/~andrew.quarcoo/janetgreen/css/style.css?v=1">'
    + '<a href="http://169.239.251.102:442/~andrew.quarcoo/janetgreen/views/login.php">x</a>'
    + '<a href="http://origin.janetgreen.org:442/~andrew.quarcoo/janetgreen?q=1">y</a>';
  const r = await handle(req('https://janetgreen.org/'), ENV, stub(html(page)));
  const body = await r.text();
  assert.ok(!body.includes('~andrew'), body);
  assert.ok(body.includes('href="/">Home<'));
  assert.ok(body.includes('href="/">Home2<'));
  assert.ok(body.includes('href="/css/style.css?v=1"'));
  assert.ok(body.includes('href="https://janetgreen.org/views/login.php"'));
  assert.ok(body.includes('href="https://janetgreen.org/?q=1"'));

  const redirect = new Response(null, { status: 302, headers: { Location: 'http://origin.janetgreen.org:442/~andrew.quarcoo/janetgreen/views/cart.php' } });
  const r2 = await handle(req('https://janetgreen.org/actions/add_to_cart_action.php', { method: 'POST', body: 'a=1' }), ENV, stub(redirect));
  assert.equal(r2.status, 302);
  assert.equal(r2.headers.get('location'), 'https://janetgreen.org/views/cart.php');
  const rel = new Response(null, { status: 302, headers: { Location: '/~andrew.quarcoo/janetgreen/views/login.php' } });
  const r3 = await handle(req('https://janetgreen.org/views/checkout.php'), ENV, stub(rel));
  assert.equal(r3.headers.get('location'), '/views/login.php');
});

test('JSON (search suggestions) is rewritten too', async () => {
  const json = new Response('{"url":"\\/~andrew.quarcoo\\/janetgreen\\/x","u2":"/~andrew.quarcoo/janetgreen/views/a.php"}', { headers: { 'Content-Type': 'application/json' } });
  const r = await handle(req('https://janetgreen.org/actions/search_suggest_action.php?q=pan'), ENV, stub(json));
  const t = await r.text();
  assert.ok(t.includes('"u2":"/views/a.php"'), t);
});

test('cookies keep working: Secure added, folder path becomes /, no Domain', () => {
  assert.equal(rewriteCookie('JGPSESSID=abc; path=/; HttpOnly; SameSite=Lax', cfg), 'JGPSESSID=abc; path=/; HttpOnly; SameSite=Lax; Secure');
  assert.equal(rewriteCookie('a=1; path=/~andrew.quarcoo/janetgreen/; HttpOnly', cfg), 'a=1; path=/; HttpOnly; Secure');
  assert.equal(rewriteCookie('a=1; Domain=169.239.251.102; Secure', cfg), 'a=1; Secure');
});

test('Set-Cookie and Cache-Control: no-store reach the browser; HSTS added', async () => {
  const up = html('ok', { 'Cache-Control': 'no-store, no-cache, must-revalidate' });
  up.headers.append('Set-Cookie', 'JGPSESSID=abc; path=/; HttpOnly');
  up.headers.append('Set-Cookie', 'JGBAG=def; path=/; HttpOnly');
  const r = await handle(req('https://janetgreen.org/'), ENV, stub(up));
  assert.deepEqual(r.headers.getSetCookie(), ['JGPSESSID=abc; path=/; HttpOnly; Secure', 'JGBAG=def; path=/; HttpOnly; Secure']);
  assert.equal(r.headers.get('cache-control'), 'no-store, no-cache, must-revalidate');
  assert.equal(r.headers.get('strict-transport-security'), 'max-age=15552000');
});

test('only static files are cached at the edge, PHP pages never', async () => {
  const f1 = stub(new Response('body{}', { headers: { 'Content-Type': 'text/css' } }));
  const r1 = await handle(req('https://janetgreen.org/css/style.css?v=2'), ENV, f1);
  assert.equal(f1.calls[0].init.cf.cacheEverything, true);
  assert.equal(r1.headers.get('cache-control'), 'public, max-age=600');

  const f2 = stub(html('page'));
  const r2 = await handle(req('https://janetgreen.org/views/cart.php'), ENV, f2);
  // No cf cache options at all on PHP pages: Cloudflare strips Set-Cookie from anything it may cache.
  assert.equal(f2.calls[0].init.cf, undefined);
  assert.equal(r2.headers.get('cache-control'), 'no-store');

  const f3 = stub(new Response('x', { headers: { 'Content-Type': 'text/css' } }));
  await handle(req('https://janetgreen.org/css/style.css', { method: 'POST', body: 'x' }), ENV, f3);
  assert.equal(f3.calls[0].init.cf, undefined);
});

test('a failed server address is retried for GET, never for POST', async () => {
  const f = stub(new Error('connect failed'), html('from backup'));
  const r = await handle(req('https://janetgreen.org/'), ENV, f);
  assert.equal(await r.text(), 'from backup');
  assert.equal(f.calls.length, 2);
  assert.ok(f.calls[1].url.startsWith('http://169-239-251-102.sslip.io:442/'));

  const f2 = stub(new Response('', { status: 522 }), html('backup'));
  const r2 = await handle(req('https://janetgreen.org/'), ENV, f2);
  assert.equal(r2.status, 200);

  const p = stub(new Error('connect failed'), html('would double-charge'));
  const rp = await handle(req('https://janetgreen.org/actions/process_payment_action.php', { method: 'POST', body: 'x=1' }), ENV, p);
  assert.equal(p.calls.length, 1);
  assert.equal(rp.status, 502);
});

test('server down: branded error page, not cached', async () => {
  const r = await handle(req('https://janetgreen.org/'), ENV, stub(new Error('down')));
  assert.equal(r.status, 502);
  assert.equal(r.headers.get('cache-control'), 'no-store');
  assert.match(await r.text(), /We'll be right back/);
});

test('old links containing the server folder redirect to the clean address', async () => {
  const f = stub(html('x'));
  const r = await handle(req('https://janetgreen.org/~andrew.quarcoo/janetgreen/views/cart.php?a=1'), ENV, f);
  assert.equal(r.status, 301);
  assert.equal(r.headers.get('location'), 'https://janetgreen.org/views/cart.php?a=1');
  assert.equal(f.calls.length, 0);
});

test('HEAD requests get headers without a body', async () => {
  const r = await handle(req('https://janetgreen.org/', { method: 'HEAD' }), ENV, stub(html('page')));
  assert.equal(r.status, 200);
  assert.equal(await r.text(), '');
});

test('no proxy key configured: header simply not sent', () => {
  const h = originHeaders(new Request('https://janetgreen.org/'), 'janetgreen.org', '');
  assert.equal(h.get('x-jg-proxy-key'), null);
});

test('makeRewriter leaves unrelated text alone', () => {
  const rw = makeRewriter(cfg, 'https://janetgreen.org');
  assert.equal(rw('<p>Pegs from ~andrew are great</p>'), '<p>Pegs from ~andrew are great</p>');
});

test('referer points at the server copy only when no secret is set', async () => {
  assert.equal(originReferer('https://janetgreen.org/views/single_product.php?id=3', 'janetgreen.org', 'http://o:442/~a/jg'),
    'http://o:442/~a/jg/views/single_product.php?id=3');
  assert.equal(originReferer('https://evil.example/x', 'janetgreen.org', 'http://o:442/~a/jg'), 'https://evil.example/x');
  let seen;
  const fake = async (url, init) => { seen = init.headers.get('referer'); return new Response('ok', { headers: { 'content-type': 'text/plain' } }); };
  const req = () => new Request('https://janetgreen.org/actions/add_to_cart_action.php', { method: 'POST', body: 'x', headers: { referer: 'https://janetgreen.org/views/cart.php' } });
  await handle(req(), { ORIGINS: 'http://o:442', ORIGIN_PATH: '/~a/jg' }, fake);
  assert.equal(seen, 'http://o:442/~a/jg/views/cart.php');
  await handle(req(), { ORIGINS: 'http://o:442', ORIGIN_PATH: '/~a/jg', JG_PROXY_KEY: 'k'.repeat(64) }, fake);
  assert.equal(seen, 'https://janetgreen.org/views/cart.php');
});
