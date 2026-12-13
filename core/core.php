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
 * core.php — included at the top of every view and action.
 * Session, configuration, error logging, autoloading and shared helpers.
 * No business logic, no SQL, no HTML output here.
 */

require_once __DIR__ . '/db_cred.php';
require_once __DIR__ . '/db_class.php';
require_once __DIR__ . '/proxy.php';      // Cloudflare: real visitor IP + HTTPS, only with the secret key

// Added after the first release: default so an older db_cred.php keeps working.
defined('EMAIL_DNS_CHECK') || define('EMAIL_DNS_CHECK', true);   // reject emails whose domain can't receive mail

// ---------------------------------------------------------------------
// Errors → our own log file (error/error.log)
// ---------------------------------------------------------------------
define('ERROR_LOG_FILE', __DIR__ . '/../error/error.log');
ini_set('log_errors', '1');
ini_set('error_log', ERROR_LOG_FILE);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

function log_error(string $message): void
{
    $line = sprintf("[%s] [%s] [%s] %s\n",
        date('Y-m-d H:i:s'),
        function_exists('get_ip') && isset($_SERVER['REMOTE_ADDR']) ? get_ip() : 'cli',
        $_SERVER['REQUEST_URI'] ?? '-',
        $message
    );
    @file_put_contents(ERROR_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

set_exception_handler(function (Throwable $e) {
    log_error(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo APP_DEBUG
        ? '<pre>' . htmlspecialchars((string) $e) . '</pre>'
        : 'Sorry, something went wrong. Please try again later.';
});

// ---------------------------------------------------------------------
// Session (hardened cookie) + timezone + security headers
// ---------------------------------------------------------------------
date_default_timezone_set('Africa/Accra');

function is_https(): bool
{
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443)) {
        return true;
    }
    // Behind Cloudflare (tunnel or direct), core/proxy.php sets HTTPS when the secret proxy key matches.
    // Forwarded headers are never trusted on their own: on a shared server even "localhost" can be anyone.
    return false;
}

if (session_status() === PHP_SESSION_NONE) {
    // Strict mode: a session ID the server didn't create is refused and replaced (stops session fixation).
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('JGPSESSID');
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=15552000');   // 180 days: browsers then always use HTTPS
    }
}

// ---------------------------------------------------------------------
// Guest bag key: each browser gets its own random key in a cookie, so a guest's bag is
// never shared with other people on the same network (school Wi-Fi, mobile carriers and
// Cloudflare all put many visitors behind one address). Stored in cart.ip_add for guests.
// ---------------------------------------------------------------------
const GUEST_BAG_COOKIE = 'JGBAG';
const GUEST_BAG_DAYS   = 30;

function guest_bag_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $token = $_COOKIE[GUEST_BAG_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        $token = bin2hex(random_bytes(16));
        if (!headers_sent() && PHP_SAPI !== 'cli') {
            setcookie(GUEST_BAG_COOKIE, $token, [
                'expires'  => time() + GUEST_BAG_DAYS * 86400,
                'path'     => '/',
                'secure'   => is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE[GUEST_BAG_COOKIE] = $token;
    }
    return $key = 'bag:' . $token;
}
if (PHP_SAPI !== 'cli') {
    guest_bag_key();     // set the cookie now, before any page output
}

// ---------------------------------------------------------------------
// Autoload Models (classes/) and Controllers (controllers/)
// ---------------------------------------------------------------------
spl_autoload_register(function (string $class) {
    foreach (['classes', 'controllers'] as $dir) {
        $file = __DIR__ . "/../$dir/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// ---------------------------------------------------------------------
// Base URL (works in a sub-folder on localhost or at a domain root)
// ---------------------------------------------------------------------
/** True when the request came in on the public domain (PUBLIC_HOST in db_cred.php). */
function on_public_host(): bool
{
    if (!defined('PUBLIC_HOST') || PUBLIC_HOST === '') {
        return false;
    }
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    return $host === strtolower(PUBLIC_HOST) || $host === 'www.' . strtolower(PUBLIC_HOST);
}

if (!defined('BASE_URL')) {
    if (on_public_host()) {
        // The domain serves the shop at its root (Cloudflare adds the server folder).
        define('BASE_URL', '/');
    } elseif (defined('BASE_URL_OVERRIDE') && BASE_URL_OVERRIDE !== '') {
        define('BASE_URL', rtrim(BASE_URL_OVERRIDE, '/') . '/');
    } else {
        // Script path inside the app (e.g. /views/home.php) removed from the URL path
        // (e.g. /janetgreen/views/home.php) leaves the app's base URL. Works with symlinks.
        $appRoot  = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $script   = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $urlPath  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $inApp    = ($script !== '' && strpos($script, $appRoot) === 0) ? substr($script, strlen($appRoot)) : '';
        $base     = ($inApp !== '' && substr($urlPath, -strlen($inApp)) === $inApp)
                    ? substr($urlPath, 0, -strlen($inApp)) : '';
        define('BASE_URL', rtrim($base, '/') . '/');
    }
}

// ---------------------------------------------------------------------
// Output / URL helpers
// ---------------------------------------------------------------------

/** Escape for HTML output — use on EVERY value printed in a view. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/**
 * Absolute URL for links that leave the site (e-mails). Uses APP_URL when set,
 * so a forged Host header can't redirect password-reset links to another site.
 */
function absolute_url(string $path = ''): string
{
    if (defined('APP_URL') && APP_URL !== '') {
        // On the public domain the shop sits at the root, whichever address this request used.
        $p = (defined('PUBLIC_HOST') && PUBLIC_HOST !== '') ? '/' . ltrim($path, '/') : url($path);
        return rtrim(APP_URL, '/') . '/' . ltrim($p, '/');
    }
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (is_https() ? 'https' : 'http') . '://' . $host . url($path);
}

function money($amount): string
{
    return 'GH₵ ' . number_format((float) $amount, 2);
}

/** Heading with a decorative script first letter, e.g. fancy('New Arrivals'). Output is escaped. */
function fancy(string $text): string
{
    return '<span class="script">' . e(mb_substr($text, 0, 1)) . '</span>' . e(mb_substr($text, 1));
}

function product_image_url(?string $filename): string
{
    $path = __DIR__ . '/../images/products/' . $filename;
    if ($filename && is_file($path)) {
        // ?v= changes when the photo is replaced, so browsers and Cloudflare don't show an old copy
        return url('images/products/' . rawurlencode($filename)) . '?v=' . filemtime($path);
    }
    return url('images/placeholder.svg');
}

function customer_image_url(?string $filename): ?string
{
    if ($filename && is_file(__DIR__ . '/../images/customers/' . $filename)) {
        return url('images/customers/' . rawurlencode($filename));
    }
    return null;
}

function redirect(string $path): void
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/** Redirect to the previous page on this site, or to $fallback. */
function redirect_back(string $fallback = 'index.php'): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));   // compare without the port
    if ($ref !== '' && strtolower((string) parse_url($ref, PHP_URL_HOST)) === $host) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

// ---------------------------------------------------------------------
// Request helpers
// ---------------------------------------------------------------------

/**
 * Client IP: REMOTE_ADDR. Behind Cloudflare, core/proxy.php has already replaced it with the
 * visitor's address when the secret proxy key matched; forwarded headers are never read here.
 */
function get_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** trim + strip_tags for plain-text input. */
function clean($value): string
{
    return trim(strip_tags((string) $value));
}

/** Returns a positive int or null. */
function positive_int($value): ?int
{
    $v = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $v === false ? null : (int) $v;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('index.php');
    }
}

// ---------------------------------------------------------------------
// CSRF protection
// ---------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        log_error('CSRF token mismatch');
        flash('error', 'Your session expired. Please try again.');
        redirect_back();
    }
}

// ---------------------------------------------------------------------
// Flash messages + old form input
// ---------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION[$type] = $message; // 'success' | 'error'
}

function take_flash(string $type): ?string
{
    $msg = $_SESSION[$type] ?? null;
    unset($_SESSION[$type]);
    return $msg;
}

function set_old(array $data): void
{
    unset($data['customer_pass'], $data['password'], $data['confirm_pass'], $data['csrf_token']);
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

// ---------------------------------------------------------------------
// Authentication / access control
// ---------------------------------------------------------------------
function is_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

function is_admin(): bool
{
    return is_logged_in() && (int) ($_SESSION['user_role'] ?? 0) === 1;
}

function current_customer_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['customer_id'] : null;
}

/** user_role for guest-checkout records: they hold a guest's orders but cannot sign in. */
const ROLE_GUEST = 3;

/**
 * Whose cart this visitor is using: the signed-in customer, or — once a guest has
 * started checkout — their guest record. Null means the IP-based guest cart.
 */
function cart_customer_id(): ?int
{
    if (is_logged_in()) {
        return (int) $_SESSION['customer_id'];
    }
    return !empty($_SESSION['guest_customer_id']) ? (int) $_SESSION['guest_customer_id'] : null;
}

/** Orders a guest placed in this browser session (the only guest orders they may view). */
function guest_can_view_order(int $orderId): bool
{
    return in_array($orderId, $_SESSION['guest_orders'] ?? [], true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if ($uri !== '' && $uri[0] === '/' && strpos($uri, '//') !== 0) {
            $_SESSION['redirect_after_login'] = $uri;
        }
        flash('error', 'Please log in to continue.');
        redirect('views/login.php');
    }
}

function require_admin(): void
{
    if (!is_logged_in()) {
        require_login();
    }
    if (!is_admin()) {
        flash('error', 'You do not have permission to access that page.');
        redirect('index.php');
    }
}

/** Store the logged-in user in the session (new session id prevents fixation). */
function login_user(array $customer): void
{
    session_regenerate_id(true);
    // A guest who started checkout and then signs in keeps their bag.
    if (!empty($_SESSION['guest_customer_id'])) {
        (new CartController())->mergeCustomerCart((int) $_SESSION['guest_customer_id'], (int) $customer['customer_id']);
    }
    unset($_SESSION['guest_customer_id'], $_SESSION['guest_email'], $_SESSION['guest_orders']);
    $_SESSION['customer_id']    = (int) $customer['customer_id'];
    $_SESSION['customer_name']  = $customer['customer_name'];
    $_SESSION['customer_email'] = $customer['customer_email'];
    $_SESSION['user_role']      = (int) $customer['user_role'];
}

// ---------------------------------------------------------------------
// Uploads — validate by real MIME type (finfo), not the browser's claim
// ---------------------------------------------------------------------
function handle_image_upload(string $field, string $folder, int $maxBytes = 2097152): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }
    return save_uploaded_image($_FILES[$field], $folder, $maxBytes);
}

/**
 * Several images from one <input type="file" name="field[]" multiple>.
 * All-or-nothing: if any file is invalid, the ones already saved are removed.
 * Returns ['ok' => true, 'filenames' => [...]] or ['ok' => false, 'error' => '...'].
 */
function handle_image_uploads(string $field, string $folder, int $maxFiles, int $maxBytes = 2097152): array
{
    $files = [];
    if (!empty($_FILES[$field]['name']) && is_array($_FILES[$field]['name'])) {
        foreach ($_FILES[$field]['name'] as $i => $name) {
            if ($_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name'     => $name,
                'tmp_name' => $_FILES[$field]['tmp_name'][$i],
                'error'    => $_FILES[$field]['error'][$i],
                'size'     => $_FILES[$field]['size'][$i],
            ];
        }
    }
    if ($files && $maxFiles < 1) {
        return ['ok' => false, 'error' => 'This product already has the most extra photos allowed. Remove some first.'];
    }
    if (count($files) > $maxFiles) {
        return ['ok' => false, 'error' => "You can add up to $maxFiles more photo" . ($maxFiles === 1 ? '' : 's') . ' for this product.'];
    }
    $saved = [];
    foreach ($files as $file) {
        $r = save_uploaded_image($file, $folder, $maxBytes);
        if (!$r['ok']) {
            foreach ($saved as $f) {
                delete_image($f, $folder);
            }
            return $r;
        }
        $saved[] = $r['filename'];
    }
    return ['ok' => true, 'filenames' => $saved];
}

/** Validates one entry of $_FILES and moves it into images/$folder under a random name. */
function save_uploaded_image(array $file, string $folder, int $maxBytes = 2097152): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed (code ' . (int) $file['error'] . ').'];
    }
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Each image must be 2 MB or smaller.'];
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
    }
    // Random name + extension from the real MIME type: no user-controlled extension.
    $filename = uniqid() . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    $dest     = __DIR__ . '/../images/' . $folder . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded image.'];
    }
    return ['ok' => true, 'filename' => $filename];
}

function delete_image(?string $filename, string $folder): void
{
    if ($filename && preg_match('/^[A-Za-z0-9_\-]+\.(jpg|png|gif|webp)$/', $filename)) {
        $path = __DIR__ . '/../images/' . $folder . '/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

// ---------------------------------------------------------------------
// Views → string (used for e-mail templates)
// ---------------------------------------------------------------------
function render_to_string(string $viewFile, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include $viewFile;
    return (string) ob_get_clean();
}

function send_mail(string $to, string $subject, string $html): bool
{
    if (!MAIL_ENABLED) {
        return false;
    }
    $headers = "MIME-Version: 1.0\r\n"
             . "Content-type: text/html; charset=UTF-8\r\n"
             . 'From: ' . APP_NAME . ' <' . MAIL_FROM . ">\r\n";
    $ok = @mail($to, $subject, $html, $headers);
    if (!$ok) {
        log_error("mail() failed for $to");
    }
    return $ok;
}

// ---------------------------------------------------------------------
// Input cleaning: no stray spaces in what customers type
// ---------------------------------------------------------------------

/** One-line text (names, cities): tags removed, ends trimmed, runs of spaces collapsed to one. */
function clean_line($value): string
{
    return trim(preg_replace('/\s+/u', ' ', strip_tags((string) $value)) ?? '');
}

/** E-mail: lower case with every space removed (no e-mail address can contain one). */
function clean_email($value): string
{
    return strtolower(preg_replace('/\s+/u', '', strip_tags((string) $value)) ?? '');
}

/**
 * Phone: spaces, dashes, dots and brackets removed. Ghana numbers written as +233 / 233
 * are stored in the local 0XXXXXXXXX form, so the same number always looks the same.
 */
function clean_phone($value): string
{
    $p = preg_replace('/[\s\-().]+/u', '', strip_tags((string) $value)) ?? '';
    if (preg_match('/^\+?233(\d{9})$/', $p, $m)) {
        $p = '0' . $m[1];
    }
    return $p;
}

/** A local 10-digit number (0XXXXXXXXX) or an international one starting with +. */
function valid_phone(string $p): bool
{
    return (bool) preg_match('/^(0\d{9}|\+\d{8,14})$/', $p);
}

/** Valid format and a domain that can actually receive mail (catches typos like gmial.con). */
function valid_email(string $email): bool
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
        return false;
    }
    if (!EMAIL_DNS_CHECK) {
        return true;
    }
    $domain = substr(strrchr($email, '@'), 1);
    return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
}

// Main-menu departments: slug => [label, category names]. Categories are matched by name
// (case-insensitive); any category not listed here still appears under "Shop All".
const NAV_GROUPS = [
    'kitchen'  => ['Kitchen & Dining',  ['Cookware', 'Cutlery', 'Kitchen Knives', 'Chopping Boards', 'Plates, Bowls & Mugs', 'Drinkware & Jugs', 'Kitchen Tools']],
    'cleaning' => ['Cleaning & Bath',   ['Brooms & Mops', 'Dustpans', 'Basins & Bowls', 'Bathroom Accessories']],
    'laundry'  => ['Laundry & Storage', ['Pegs & Laundry', 'Storage & Containers']],
];

/** Departments with their matching category rows: slug => ['label' => ..., 'cats' => [rows]]. Empty departments are skipped. */
function nav_groups(array $categories): array
{
    $byName = [];
    foreach ($categories as $c) {
        $byName[mb_strtolower($c['cat_name'])] = $c;
    }
    $groups = [];
    foreach (NAV_GROUPS as $slug => [$label, $names]) {
        $cats = [];
        foreach ($names as $n) {
            if (isset($byName[mb_strtolower($n)])) {
                $cats[] = $byName[mb_strtolower($n)];
            }
        }
        if ($cats) {
            $groups[$slug] = ['label' => $label, 'cats' => $cats];
        }
    }
    return $groups;
}

// Order statuses used across the admin and customer views.
const ORDER_STATUSES = ['paid', 'processing', 'ready for pickup', 'collected', 'cancelled'];

// ---------------------------------------------------------------------
// Shared input validation (mirrors the regexes in js/validate.js and the
// column lengths in the customer table)
// ---------------------------------------------------------------------

function validate_profile(array $in, bool $withEmailAndPassword): array
{
    $d = [
        'name'    => clean_line($in['customer_name'] ?? ''),
        'country' => clean_line($in['customer_country'] ?? ''),
        'city'    => clean_line($in['customer_city'] ?? ''),
        'contact' => clean_phone($in['customer_contact'] ?? ''),
        'address' => clean_line($in['customer_address'] ?? ''),
    ];
    $errors = [];
    if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 100)  $errors[] = 'Full name must be 2–100 characters.';
    if ($d['country'] === '' || mb_strlen($d['country']) > 30)      $errors[] = 'Please choose your country.';
    if ($d['city'] === '' || mb_strlen($d['city']) > 30)            $errors[] = 'City is required (max 30 characters).';
    if (!valid_phone($d['contact']))                                $errors[] = 'Enter a valid phone number, e.g. 0241234567 or +233241234567.';
    if (mb_strlen($d['address']) > 255)                             $errors[] = 'Address is too long.';

    if ($withEmailAndPassword) {
        $d['email']    = clean_email($in['customer_email'] ?? '');
        $d['password'] = (string) ($in['customer_pass'] ?? '');
        $confirm       = (string) ($in['confirm_pass'] ?? '');
        if (!valid_email($d['email'])) {
            $errors[] = 'Enter a real email address (max 50 characters). We couldn\'t find a mail server for this one; check the spelling.';
        }
        if (!strong_password($d['password'])) {
            $errors[] = PASSWORD_RULE;
        }
        // Forms with a "Show password" button don't send a confirmation field.
        if (array_key_exists('confirm_pass', $in) && $d['password'] !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
    }
    return [$d, $errors];
}

/** Password standard: 8–72 characters with upper and lower case letters, a number and a special character. */
const PASSWORD_RULE = 'Password must be 8–72 characters and include an uppercase letter, a lowercase letter, a number and a special character (e.g. ! @ # $).';

function strong_password(string $p): bool
{
    return strlen($p) >= 8 && strlen($p) <= 72
        && preg_match('/[A-Z]/', $p) && preg_match('/[a-z]/', $p)
        && preg_match('/\d/', $p) && preg_match('/[^A-Za-z0-9]/', $p);
}
