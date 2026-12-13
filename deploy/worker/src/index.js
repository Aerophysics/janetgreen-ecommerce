/*
 * AI Declaration (Deployment)
 * Your contribution: 34%
 *     I handled buying the domain, the Cloudflare account, the server, and deciding to put the shop
 *     behind Cloudflare.
 *     Why I did this myself: the accounts, hosting and go-live decisions are mine to make.
 * AI contribution: 66% (Claude by Anthropic, through Claude Code)
 *     AI drafted the Cloudflare Worker code, server rules and deploy scripts from my instructions.
 *     Why AI: Cloudflare Worker and server configuration needed specialist knowledge.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * janetgreen — Cloudflare Worker in front of the school server.
 *
 * Visitors use https://janetgreen.org; the shop itself runs on the school server at
 * http://<server>:442/~andrew.quarcoo/janetgreen/. This Worker:
 *   - redirects http:// to https:// (301)
 *   - maps /path on the domain to ORIGIN_PATH/path on the server, refusing path tricks
 *   - removes X-JG-* and X-Forwarded-* headers sent by visitors, then adds the secret proxy key,
 *     the visitor's IP, the scheme and the public host for core/proxy.php to check
 *   - rewrites links, redirects and cookie paths that mention the server folder back to the domain
 *   - caches only static files (css/js/images/fonts) at the edge for 10 minutes; PHP pages never
 *   - marks cookies Secure and sends HSTS
 *   - tries the next server address if one fails, for GET/HEAD only (a form or payment is never sent twice)
 *   - shows a small branded page if the server can't be reached
 */

const DEFAULT_ORIGINS = 'http://origin.janetgreen.org:442,http://169-239-251-102.sslip.io:442';
const DEFAULT_ORIGIN_PATH = '/~andrew.quarcoo/janetgreen';
const STATIC_TTL = 600; // seconds
const STATIC_EXT = /\.(css|js|mjs|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|otf|wasm|map)$/i;
const TEXT_TYPES = /^(text\/|application\/(json|javascript|xml|xhtml\+xml|manifest\+json)|image\/svg\+xml)/i;
const HSTS = 'max-age=15552000';

export function config(env = {}) {
  const origins = String(env.ORIGINS || DEFAULT_ORIGINS).split(',').map((s) => s.trim().replace(/\/+$/, '')).filter(Boolean);
  const originPath = '/' + String(env.ORIGIN_PATH || DEFAULT_ORIGIN_PATH).replace(/^\/+|\/+$/g, '');
  return { origins, originPath, key: env.JG_PROXY_KEY || '' };
}

/** True for paths that try to climb out of the shop folder or smuggle odd characters. */
export function isUnsafePath(rawUrl) {
  const afterHost = rawUrl.replace(/^[a-z]+:\/\/[^/]*/i, '');
  const path = afterHost.split(/[?#]/)[0];
  let decoded;
  try {
    decoded = decodeURIComponent(path);
  } catch {
    return true; // malformed %-encoding
  }
  return /\\|\0/.test(path) || /\\|\0/.test(decoded) || /(^|\/)\.\.?(\/|$)/.test(decoded) || /%2e|%2f|%5c|%00/i.test(path.replace(/%25/g, ''));
}

export function isStatic(method, pathname) {
  return (method === 'GET' || method === 'HEAD') && STATIC_EXT.test(pathname);
}

/** Headers for the server: visitor's own X-JG-* / X-Forwarded-* removed, trusted ones added. */
export function originHeaders(request, publicHost, key) {
  const h = new Headers();
  for (const [name, value] of request.headers) {
    const n = name.toLowerCase();
    if (n.startsWith('x-jg-') || n.startsWith('x-forwarded-') || n === 'host' || n === 'cf-connecting-ip' || n === 'x-real-ip' || n === 'forwarded') continue;
    h.append(name, value);
  }
  const ip = request.headers.get('cf-connecting-ip') || '';
  if (key) h.set('X-JG-Proxy-Key', key);
  if (ip) h.set('X-JG-Client-IP', ip);
  h.set('X-JG-Proto', 'https');
  h.set('X-JG-Host', publicHost);
  return h;
}

/**
 * Without the proxy secret the server sees its own host name, not janetgreen.org, so the shop's
 * "back to the page you came from" check would fail. Point the Referer at the server copy of the
 * same page so it matches. With the secret, proxy.php restores the public host and this is skipped.
 */
export function originReferer(referer, publicHost, originBase) {
  if (!referer) return referer;
  try {
    const r = new URL(referer);
    if (r.host !== publicHost) return referer;
    return originBase + r.pathname + r.search;
  } catch (e) {
    return referer;
  }
}

/** Turns any mention of the server address / folder into the public site. */
export function makeRewriter(cfg, publicOrigin) {
  const prefixes = [];
  for (const o of cfg.origins) {
    prefixes.push(o + cfg.originPath);
    prefixes.push(o.replace(/^http:/, 'https:') + cfg.originPath);
    const bare = o.replace(/:\d+$/, '');
    prefixes.push(bare + cfg.originPath);
  }
  prefixes.push('http://169.239.251.102:442' + cfg.originPath);
  // Full URLs first (they become the public origin), then the bare folder path (becomes "").
  const escaped = prefixes.map((p) => p.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
  const full = new RegExp('(' + escaped.join('|') + ')(?=/|"|\'|\\?|#|\\s|<|$)', 'g');
  const folder = new RegExp(cfg.originPath.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?=/|"|\'|\\?|#|\\s|<|$)', 'g');
  // Keep a "/" when the folder was the whole path (e.g. the home link), drop it otherwise.
  const tail = (match, ...args) => {
    const str = args[args.length - 1];
    const off = args[args.length - 2];
    return str[off + match.length] === '/' ? '' : '/';
  };
  return (text) => text
    .replace(full, (m, ...a) => publicOrigin + tail(m, ...a))
    .replace(folder, tail);
}

export function rewriteLocation(location, cfg, publicOrigin, rewrite) {
  if (!location) return location;
  const out = rewrite(location);
  return out === '' ? '/' : out;
}

export function rewriteCookie(cookie, cfg) {
  let c = cookie;
  const folder = cfg.originPath.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  c = c.replace(new RegExp(';\\s*path=' + folder + '/?', 'i'), '; path=/');
  c = c.replace(/;\s*domain=[^;]*/i, ''); // host-only cookie on the public domain
  if (!/;\s*secure(\s*;|\s*$)/i.test(c)) c += '; Secure';
  return c;
}

export function errorPage(status = 502) {
  const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>We'll be right back | Janet Green</title>
<style>body{margin:0;font-family:Inter,Helvetica,Arial,sans-serif;background:#f3f1ec;color:#141a16;display:grid;place-items:center;min-height:100vh;padding:24px;box-sizing:border-box}
.card{background:#fff;border-radius:24px;padding:40px 32px;max-width:460px;text-align:center}
.mark{width:56px;height:56px;border-radius:14px;background:#0f2a1b;color:#d8b25a;display:inline-grid;place-items:center;font:600 24px Georgia,serif;margin-bottom:18px}
h1{font:600 28px/1.2 Georgia,'Times New Roman',serif;margin:0 0 10px}p{margin:0 0 8px;line-height:1.6;color:#4b524d}a{color:#0f2a1b;font-weight:600}</style></head>
<body><div class="card"><div class="mark">JG</div><h1>We'll be right back</h1>
<p>Janet Green's online shop can't be reached at the moment. Please try again in a few minutes.</p>
<p>Need something now? Call <a href="tel:0532624957">0532624957</a>.</p></div></body></html>`;
  return new Response(html, {
    status,
    headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store', 'Retry-After': '120', 'Strict-Transport-Security': HSTS },
  });
}

async function finish(upstream, request, cfg, publicOrigin, staticAsset) {
  const rewrite = makeRewriter(cfg, publicOrigin);
  const headers = new Headers();
  for (const [name, value] of upstream.headers) {
    const n = name.toLowerCase();
    if (n === 'set-cookie' || n === 'content-length' || n === 'x-powered-by') continue;
    headers.append(name, value);
  }
  for (const c of upstream.headers.getSetCookie ? upstream.headers.getSetCookie() : []) {
    headers.append('Set-Cookie', rewriteCookie(c, cfg));
  }
  const loc = upstream.headers.get('location');
  if (loc) headers.set('Location', rewriteLocation(loc, cfg, publicOrigin, rewrite));
  headers.set('Strict-Transport-Security', HSTS);
  if (staticAsset && upstream.status === 200) {
    headers.set('Cache-Control', `public, max-age=${STATIC_TTL}`);
  } else if (!staticAsset && !headers.has('cache-control')) {
    headers.set('Cache-Control', 'no-store');
  }

  const type = upstream.headers.get('content-type') || '';
  let body = upstream.body;
  if (request.method !== 'HEAD' && upstream.body && TEXT_TYPES.test(type)) {
    body = rewrite(await upstream.text());
  }
  return new Response(request.method === 'HEAD' ? null : body, { status: upstream.status, statusText: upstream.statusText, headers });
}

export async function handle(request, env = {}, fetchImpl = fetch) {
  const url = new URL(request.url);
  if (url.protocol === 'http:') {
    url.protocol = 'https:';
    return Response.redirect(url.toString(), 301);
  }
  if (isUnsafePath(request.url)) {
    return new Response('Bad request', { status: 400, headers: { 'Content-Type': 'text/plain', 'Strict-Transport-Security': HSTS } });
  }
  const cfg = config(env);
  const publicOrigin = url.origin;

  // Old links that still contain the server folder: send them to the clean address.
  if (url.pathname === cfg.originPath || url.pathname.startsWith(cfg.originPath + '/')) {
    const clean = url.pathname.slice(cfg.originPath.length) || '/';
    return Response.redirect(publicOrigin + clean + url.search, 301);
  }

  const staticAsset = isStatic(request.method, url.pathname);
  const headers = originHeaders(request, url.host, cfg.key);
  const retryable = request.method === 'GET' || request.method === 'HEAD';
  const targets = retryable ? cfg.origins : cfg.origins.slice(0, 1);

  for (let i = 0; i < targets.length; i++) {
    const target = targets[i] + cfg.originPath + url.pathname + url.search;
    try {
      if (!cfg.key && request.headers.get('referer')) {
        headers.set('Referer', originReferer(request.headers.get('referer'), url.host, targets[i] + cfg.originPath));
      }
      const init = { method: request.method, headers, redirect: 'manual' };
      if (!retryable) init.body = request.body;
      // Static files: cache at the edge. PHP pages: no cache options at all — any cache setting makes
      // Cloudflare treat the response as cacheable and strip its Set-Cookie headers (sessions, bags).
      if (staticAsset) init.cf = { cacheEverything: true, cacheTtlByStatus: { '200-299': STATIC_TTL, '300-599': 0 } };
      const upstream = await fetchImpl(target, init);
      // A dead origin answers 52x via Cloudflare; try the next one for safe requests.
      if (retryable && upstream.status >= 520 && upstream.status <= 530 && i < targets.length - 1) continue;
      return await finish(upstream, request, cfg, publicOrigin, staticAsset);
    } catch (e) {
      if (i === targets.length - 1) break;
    }
  }
  return errorPage(502);
}

export default {
  fetch(request, env) {
    return handle(request, env);
  },
};
