# Janet Green Plastic Ventures — E-commerce Platform

A web store for **Janet Green Plastic Ventures**, a household goods importer and retailer in Accra, Ghana.
Customers can browse pegs, cutlery, brooms, dustpans, knives, chopping boards, plates and storage items by
**category, material, price and item type**, search (with photo suggestions while typing), add items to a cart, and pay with **Mobile Money or card** through Paystack.
Admins manage the catalogue, stock, orders and customers from a dashboard.

**Stack:** PHP 8 (no framework, MVC), MySQL/MariaDB, HTML5, CSS3, vanilla JavaScript, Paystack Inline JS + Verify API.

---

## 1. Features

| Customer | Admin |
|---|---|
| Browse the home page, category tiles, featured products and new arrivals | Dashboard: total sales, today's sales, orders to fulfil, customers, low-stock alerts |
| Shop page with filters (category, material, price, item type), sorting and pagination; out-of-stock items are hidden | Six-month sales chart and top-selling products |
| Keyword search (title, keywords, category, material) with live suggestions | Add, edit and delete products, with a main photo and up to 8 extra angles |
| Product detail page with stock status, quantity picker and related products; photo arrows and thumbnails for every angle, click to enlarge | Quick stock updates from the product list and dashboard |
| Guest cart (by IP), merged into the customer's cart on login | Add, edit and delete categories and materials |
| Update quantities, remove items, stock limits enforced | Orders list with status filter; order detail and status updates |
| Checkout: **pickup only** (free, from the shop in Accra; no delivery); **guest checkout** (no account needed) | Customer list; promote a customer to admin or demote an admin |
| **Pay with Mobile Money** (MTN, Telecel, AirtelTigo) or **card** (Visa, Mastercard) | Printable invoices |
| Invoice, order history and order tracking | |
| Edit profile and photo, change password, delete account | |
| Pickup, terms (no returns) and privacy page | |

---

## 2. Run it locally (XAMPP)

1. Copy this folder to `/Applications/XAMPP/xamppfiles/htdocs/janetgreen` (on Windows: `C:\xampp\htdocs\janetgreen`).
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Import the database. Either use phpMyAdmin → Import → `database/janetgreen.sql`, or run:
   ```bash
   mysql -u root -p < database/janetgreen.sql
   ```
4. Create your credentials file:
   ```bash
   cp core/db_cred.sample.php core/db_cred.php
   ```
   Then fill in the DB user and password and your **Paystack test keys** (Dashboard → Settings → API Keys & Webhooks).
5. Open http://localhost/janetgreen/

### Default admin
| Email | Password |
|---|---|
| `admin@janetgreen.com` | `Admin@2026` |

Change this password after your first login (My Account → Change password).

**How to register another admin:** the person creates a normal account on the Register page. An existing admin
then opens **Admin → Customers** and clicks **Make admin**.

### Paystack test payments
- **Card:** `4084 0840 8408 4081`, any future expiry date, CVV `408`.
- **Mobile Money:** choose "Pay with Mobile Money" and use the test number shown in the Paystack popup
  (see https://paystack.com/docs/payments/test-payments).
- The Paystack account must have **GHS** enabled, with **Card** and **Mobile Money** channels switched on.

### Forgot password (local testing)
"Forgot your password?" on the sign-in page e-mails a one-time link (valid 30 minutes). On XAMPP, where e-mail is
off (`MAIL_ENABLED = false`) and `APP_DEBUG = true`, the link is shown on the page instead so you can test it.
On the live site (`APP_DEBUG = false`) it is only ever e-mailed.

### Updating an existing database
If you imported `janetgreen.sql` before December 2026, run `database/migration_2026-12_reset_webhook.sql` once
(phpMyAdmin → Import) to add the `password_resets` and `pending_payments` tables, then
`database/migration_2026-12_remove_brands.sql` to drop the old brands table, `database/migration_2026-12_pickup_only.sql`
for the pickup order statuses and `database/migration_2026-12_product_gallery.sql` for the extra product photos.
New installs don't need any of them.

### Branding and photos
- `images/logo-mark.png` (header, footer, app icon) and `images/favicon.png` (browser tab) come from the JG monogram logo.
- Home page photos: `images/hero.jpg` (big banner), `images/intro.jpg` (feature image) and `images/band.jpg` (category banner). Replace any of them with a photo of the shop or products using the same file name.
- Sample product photos are `images/products/seed-*.jpg` (extra angles are `seed-*-2/3/4.jpg`, listed in the `product_images` table), free CC0/Creative Commons stock images and AI illustrations (credits in `CREDITS.md`). Replace them with real product photos from **Admin → Products → Edit**.

---

### Guest checkout
Shoppers can pay without an account. At checkout a guest gives an email; the order is saved under a
guest record (`user_role = 3`, random unusable password) so payment, the webhook and the receipt work the
same way as for accounts. An email that belongs to a real account must sign in instead. Guests can only
view orders placed in their own browser session. Registering later with the same email upgrades the guest
record to a normal account, which keeps its orders. Guest records cannot sign in or reset a password.

### Behind Cloudflare: real visitor address, HTTPS and guest bags
janetgreen.org reaches the school server through a Cloudflare Worker (`deploy/worker/`). The Worker forwards each
visit to the server folder, hides the server address and folder from pages, links, redirects and cookies, caches
static files for 10 minutes, and adds four headers: a secret `X-JG-Proxy-Key`, `X-JG-Client-IP` (visitor address),
`X-JG-Proto: https` and `X-JG-Host`. Any such headers sent by a visitor are removed first. `core/proxy.php` checks the
key against `JG_PROXY_SECRET` in `core/proxy_cred.php` (git-ignored; copy `core/proxy_cred.sample.php`) with
`hash_equals`. Only when it matches are the other headers believed (visitor address for login and reset limits;
HTTPS for Secure cookies and HSTS; the public host name). Anyone else's forwarded headers are ignored, including
requests from the server itself. Without the file, the site works as a plain direct site.

The Worker's secret is set in the Cloudflare dashboard (Workers → janetgreen → Settings → Variables and secrets →
`JG_PROXY_KEY`, type Secret) to the same value as `JG_PROXY_SECRET`. Worker tests: `cd deploy/worker && npm test`.

Guest bags are tied to a random per-browser cookie (`JGBAG`, 30 days, HttpOnly) instead of the network address, so
people sharing one address (school Wi-Fi, mobile networks, Cloudflare) never see each other's bag. Sessions use
strict mode, so a session ID the server didn't issue is refused (no session fixation).

Tests: `php tests/proxy_test.php` (trust rule) and `php tests/http_security_test.php [base-url]` (cookies, HSTS,
forged headers, session fixation, separate guest bags), e.g. against `https://janetgreen.org`.

### Clean input
Emails are checked for a domain that can receive mail (catches typos like `gmial.con`).
Spaces are removed as customers type emails and phone numbers; other boxes can't start with a space or hold
double spaces. The server cleans the same way (`clean_email`, `clean_phone`, `clean_line` in `core/core.php`) and
stores Ghana numbers as `0XXXXXXXXX`.

## 3. Deploy to a live server

1. Upload all files to `public_html/` (or a sub-folder) using cPanel File Manager, FTP or `git clone`.
2. In cPanel, create a MySQL database and user. Then:
   - delete the `CREATE DATABASE` and `USE` lines at the top of `database/janetgreen.sql`;
   - import the file in phpMyAdmin.
3. Create `core/db_cred.php` on the server with the live DB details and Paystack keys, and set:
   ```php
   define('APP_DEBUG', false);
   define('BASE_URL_OVERRIDE', '/');                     // or '/subfolder/' if not at the domain root
   define('APP_URL', 'https://www.yourdomain.com');      // scheme + domain only, used in e-mailed links
   define('MAIL_ENABLED', true);                         // order + password-reset e-mails
   ```
4. Enable **HTTPS** (free AutoSSL or Let's Encrypt in cPanel). The session cookie becomes `Secure` automatically.
5. Make sure `images/products/`, `images/customers/` and `error/` are writable by PHP (chmod 755 or 775).
6. Apache must allow `.htaccess` overrides (`AllowOverride All`). These files block direct access to `core/`,
   `classes/`, `controllers/`, `database/` and `error/`, and stop scripts from running in the upload folders.
7. **Paystack webhook:** in the Paystack dashboard → Settings → API Keys & Webhooks, set the **Webhook URL** to
   `https://www.yourdomain.com/actions/paystack_webhook.php` (test mode and live mode each have their own field).

---

## 4. Architecture (MVC)

```
Browser ──► views/*.php ──► controllers/*.php ──► classes/*.php ──► MySQL
   │            ▲  (display only)  (rules, validation)  (all SQL, prepared statements)
   │            │
   └─ form POST ► actions/*.php ──► controller ──► model ──► redirect back to a view
                   (sanitise, CSRF check, set flash message, redirect; never echo HTML)
```

| Layer | Folder | Responsibility |
|---|---|---|
| Core | `core/` | `db_class.php` (one shared mysqli connection and prepared-statement helpers), `db_cred.php` (secrets), `core.php` (session, helpers, access control, CSRF, uploads, error logger) |
| Model | `classes/` | `CustomerClass`, `ProductClass` (products, categories, materials), `CartClass`, `OrderClass` (orders, payments, reports). SQL only. |
| Controller | `controllers/` | `CustomerController`, `ProductController`, `CartController`, `OrderController`. Business rules (e.g. duplicate email, stock limits, last-admin protection, Paystack verification). Return arrays; no output. |
| Actions | `actions/` | One file per form submission (`register_action.php`, `add_to_cart_action.php`, `process_payment_action.php`, …). |
| Views | `views/` | HTML templates. Shared layout in `views/layout/`, reusable parts in `views/partials/`, customer area in `views/account/`, admin area in `views/admin/`. |
| Assets | `css/`, `js/`, `images/` | `validate.js` (regex form validation, image checks) and `cart.js` (quantity stepper, bag remove popup, live search suggestions, mobile filters). |

### Database (11 tables)
`customer`, `categories`, `materials`, `products`, `cart`, `orders`, `orderdetails`, `payment`, `login_attempts`, `password_resets`, `pending_payments`.
- `products` has foreign keys to category and material, plus a `product_stock` column.
- `orderdetails.unit_price` stores the price at the time of sale, so later price changes don't alter old invoices.
- `orders.customer_id` and `payment.customer_id` are set to `NULL` if a customer deletes their account, so sales records survive.
- `payment.reference` is `UNIQUE`, so the same Paystack payment can never be recorded twice.

### Payment flow
1. **Checkout** (`checkout_action.php`) validates contact details and stock (pickup only, no fee). It then stores the total and a
   **server-generated reference** (`JGP-YYYYmmddHHMMSS-XXXXXXXX`) in the session and in `pending_payments`.
2. **Payment page** opens Paystack Inline with that reference and amount (in pesewas), limited to the
   `mobile_money` or `card` channel depending on which button the customer clicks.
3. Paystack sends the browser to `process_payment_action.php?reference=…` **and** calls the webhook
   `paystack_webhook.php` from its own servers (signed with HMAC-SHA512). Both run `OrderController::completePayment()`, which:
   - finds the saved checkout in `pending_payments` (the callback also checks it belongs to this browser's customer or guest);
   - calls `GET https://api.paystack.co/transaction/verify/{ref}` with the **secret key** over cURL;
   - requires `status = success`, a matching reference, currency **GHS** and the **exact amount**;
   - re-checks that the cart still adds up to the amount paid;
   - runs one **DB transaction**: creates the invoice and order, copies cart rows into order details,
     reduces stock, records the payment and empties the cart.
   - whichever path arrives first creates the order; the other finds it, so nothing is recorded twice.
4. The customer is redirected to the invoice (`payment_success.php`), and an e-mail is sent if `MAIL_ENABLED` is on.
   If they closed the browser after paying, the webhook still records the order and sends the e-mail.

---

## 5. Security

| Threat | Protection |
|---|---|
| SQL injection | Every query with input uses mysqli prepared statements (`Database::run()`). Table and column names come only from whitelists. |
| XSS | All output passes through `e()` (`htmlspecialchars`). Input is trimmed and stripped of tags. |
| CSRF | A per-session token on every POST form, checked with `hash_equals` in each action. Add-to-cart uses POST, not a GET link. |
| Password theft | `password_hash` (bcrypt), `password_verify` and automatic rehashing. Rules: 8–72 characters with an uppercase letter, a lowercase letter, a number and a special character. |
| Brute force | 5 failed logins per IP and email lock that pair out for 15 minutes (`login_attempts` table). |
| Session fixation and hijacking | `session_regenerate_id()` on login and password change. Cookie is `HttpOnly`, `SameSite=Lax`, and `Secure` on HTTPS. |
| Access control | `require_login()` and `require_admin()` run before any output. Customers can only open their own invoices. |
| Malicious uploads | Real MIME type checked with `finfo` plus `getimagesize`; 2 MB limit; random filenames; scripts blocked from running in upload folders. |
| Payment fraud | Server-side Paystack verification of status, reference, currency and amount. Unique reference. Session-bound reference. |
| Information leaks | `APP_DEBUG=false` hides errors from visitors. Errors go to `error/error.log`, which can't be opened from the web. Secrets live in a gitignored `db_cred.php`. |
| Clickjacking and MIME sniffing | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff` and `Referrer-Policy` headers. |

---

## 6. Folder structure

```
core/         db_class.php, db_cred.php (gitignored), db_cred.sample.php, core.php
classes/      CustomerClass, ProductClass, CartClass, OrderClass
controllers/  CustomerController, ProductController, CartController, OrderController
actions/      register, login, update_account, change_pass, delete_account, update_role,
              add/update/delete_{category,material,product}, update_stock,
              add_to_cart, remove_from_cart, update_qty, checkout, process_payment, update_order_status
views/        home, all_products, single_product, search_results, cart, checkout, payment,
              payment_success, payment_failed, login, register, policies
  layout/     header, footer, sidebar
  partials/   product_card, invoice, profile_fields
  account/    my_account, order, edit_account, change_pass, delete_account
  admin/      dashboard, products, product, category, material, orders, order, customers
  emails/     order_confirmation
css/ js/ images/ error/ database/janetgreen.sql
index.php  logout.php
```
