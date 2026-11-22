# Brada — Clothing Store & Admin Portal

A complete clothing storefront and admin portal built with Laravel: catalog, product variants, cart, guest checkout, coupons, shipping zones, orders with stock locking, invoices, reviews, CMS pages, a homepage builder, a theme editor, roles and permissions, an activity log and full English/Arabic (RTL) support.

---

## 1. Requirements

| Component | Version used |
|---|---|
| PHP | 8.3+ (CLI, `gd`, `mbstring`, `pdo_mysql`/`pdo_sqlite`, `fileinfo`) |
| Laravel | 12.73 |
| Database | MySQL 8 (production) — SQLite is supported for local development |
| Node | 20+ (asset build only) |
| Composer | 2.x |

**Framework note:** the PRD specified Laravel 11. Composer's security-advisory policy on this machine blocks installing Laravel 11, so the project was built on **Laravel 12.73**. The application code follows the Laravel 11+ structure (`bootstrap/app.php` configuration, no `Kernel.php`), so there are no architectural differences — only newer framework patch versions.

---

## 2. Local setup

```bash
composer install
cp .env.example .env          # then edit the database block
php artisan key:generate
```

### Database

**Option A — SQLite (fastest, used for the demo data):**

```dotenv
DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/database/database.sqlite
```

```bash
touch database/database.sqlite
php artisan migrate:fresh --seed
```

**Option B — MySQL 8 (production target):**

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=brada
DB_USERNAME=brada
DB_PASSWORD=secret
```

```sql
CREATE DATABASE brada CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'brada'@'localhost' IDENTIFIED BY 'secret';
GRANT ALL PRIVILEGES ON brada.* TO 'brada'@'localhost';
```

```bash
php artisan migrate:fresh --seed
```

### Storage, assets, run

```bash
php artisan storage:link
npm install
npm run build
php artisan serve            # http://localhost:8000
```

For asset hot-reload use `npm run dev` in a second terminal.

### Run and stop on Windows (START.bat / STOP.bat)

Double-click **`START.bat`** in the project folder. It starts the server on all
network interfaces, waits until it answers, prints the local and network URLs and
opens the store in your browser. The server keeps running when the window closes,
and it writes its process id to `storage/app/serve.pid` plus logs to
`storage/logs/serve.log`.

Double-click **`STOP.bat`** to stop it again. It only stops a PHP process that is
listening on port 8000 (it checks the pid file first, then the port), so it will
not touch other programs.

To use a different port, change `set "PORT=8000"` at the top of both files.

### Opening the store to your local network

`START.bat` already binds to `0.0.0.0`, so any phone or laptop on the same Wi-Fi
can open `http://<your-lan-ip>:8000` (the script prints the exact address, for
example `http://192.168.100.67:8000`). Websites visited over a LAN IP get their
own session, so a cart or login made on `localhost` is not shared with the IP.

Windows Firewall may block the port the first time. If another device cannot
connect, either allow the prompt that Windows shows for PHP, or run this once in
an **administrator** Command Prompt (it only opens the port to your own subnet):

```bat
netsh advfirewall firewall add rule name="Brada dev server (port 8000)" dir=in action=allow protocol=TCP localport=8000 profile=private,public remoteip=localsubnet
```

Remove the rule again with:

```bat
netsh advfirewall firewall delete rule name="Brada dev server (port 8000)"
```

Notes for LAN use: this is the PHP development server, so keep `APP_DEBUG=true`
only on trusted networks and do not expose the port to the internet. For a real
deployment serve the app through Nginx/Apache as described in section 9.

### Demo accounts

All seeded accounts use the password `password`.

| Role | Email | Can do |
|---|---|---|
| Manager | `manager@brada.test` | Everything, including settings, staff and roles |
| Order Clerk | `clerk@brada.test` | Orders, customers, dashboard only (403 elsewhere) |
| Customer | `layla@example.com` | Storefront account, orders, wishlist |

The storefront is at `/`, the admin portal at `/admin/login`.

---

## 3. What is included

**Storefront** — home page built from configurable sections, catalog with filters (category, brand, colour, size, price), product pages with colour/size variant selection and stock indicators, quick add to bag, mini-cart, cart, coupon codes, shipping estimate by governorate, guest or account checkout, thank-you page, order tracking for customers, wishlist, reviews (moderated), search with suggestions, newsletter, contact form, CMS pages, 404/500 pages, maintenance mode, `sitemap.xml` and `robots.txt`.

**Admin portal** — dashboard with sales and stock KPIs, products with variants and image uploads (converted to WebP), categories, brands, collections, attributes, inventory with CSV import/export and movement history, orders with status timeline, invoices and packing slips (PDF), refunds, customers, review moderation, coupons, homepage builder with drag-to-reorder, banners, menus, pages, appearance/theme editor with draft & publish, media library, staff, roles & permissions, activity log, contact inbox and newsletter subscribers.

**Cross-cutting** — `spatie/laravel-permission` roles, Form Requests, Policies, service classes, PHP enums, soft deletes, `decimal(12,3)` money columns, stock locking inside a database transaction, activity logging, English + Arabic translations with RTL, and a dynamic CSS-variable theme (no rebuild needed when a manager changes colours).

---

## 4. Architecture

```
app/
  Enums/            OrderStatus, PaymentStatus, ProductStatus, CouponType, ...
  Http/Controllers/
    Admin/          24 admin controllers (one per resource)
    Store/          storefront controllers
    Account/        customer account area
    Auth/           login, register, password reset
  Http/Requests/    validation
  Http/Middleware/  EnsureStaff, EnsureStoreOpen, SetLocale, SecurityHeaders
  Models/           ~30 Eloquent models
  Policies/         authorization for admin resources
  Services/         CartService, PricingService, InventoryService, OrderService,
                    ProductService, MediaService, SettingService, ThemeService,
                    Payments/{PaymentManager, PaymentGateway, ExampleGateway}
  Support/          helpers.php (money(), setting(), theme_css(), media_url()),
                    Permissions.php, SettingsSchema.php
resources/
  views/store/      storefront + section partials
  views/admin/      admin portal
  views/emails/     transactional email templates
  css/app.css       Tailwind entry; theme tokens are CSS variables
  js/app.js         Alpine components (product options, cart drawer, admin UI)
lang/en, lang/ar    translations
routes/web.php      storefront, account, auth
routes/admin.php    admin portal (prefix /admin)
```

### Money

Every monetary column is `decimal(12,3)` and values are rendered through the `money()` helper, which reads `currency.code`, `currency.symbol`, `currency.decimals` and `currency.position` from the settings table. The seed data uses **JOD with 3 decimals**.

### Theme

`ThemeService` stores a draft and a published set of colours, fonts and layout options. `theme_css()` emits the published values as `:root` CSS variables, and `tailwind.config.js` maps utilities such as `bg-primary` onto those variables, so changing a colour in **Admin → Appearance → Publish** updates the storefront immediately.

### Settings

`SettingService` reads and writes the `settings` table with a per-request cache; the `setting('group.key', $default)` helper is available everywhere (Blade included). The admin screens are generated from `App\Support\SettingsSchema`.

---

## 5. Payments

`App\Services\Payments\PaymentManager` resolves gateways from `config/store.php`. A gateway implements:

```php
interface PaymentGateway
{
    public function key(): string;
    public function label(): string;
    public function enabled(): bool;
    /** Return a redirect URL for hosted checkout, or null for offline payment. */
    public function charge(Order $order): ?string;
}
```

Two gateways ship with the project: `example` (offline demo, order confirmed immediately) and `cod` (cash on delivery, marked paid when the order is delivered). To add a real provider:

1. Create `app/Services/Payments/StripeGateway.php` implementing the interface.
2. Register it in `config/store.php` under `payment_methods`.
3. Add the provider's keys to `.env` and read them with `config()`/`env()`.
4. Add a webhook route that calls `OrderService::markPaid($order, $transactionId)`.

Card data never touches this application: hosted checkout pages are used and only the transaction reference is stored.

---

## 6. Emails

`MAIL_MAILER=log` in local development writes emails to `storage/logs/laravel.log`. Emails sent: order placed (customer + store), order status change, contact form notification, restock alerts. Templates live in `resources/views/emails`.

In production set `MAIL_MAILER=smtp` with your provider's credentials and a verified `MAIL_FROM_ADDRESS`.

---

## 7. Tests

```bash
php artisan test
```

Covers the cart (merge, stock cap, out-of-stock), checkout (stock decrement, insufficient stock, cancel restoring stock exactly once), coupons (percentage, minimum order, expiry, free shipping), permissions (manager access, limited role 403, customer rejection, guest redirect) and variant generation.

---

## 8. Deployment

1. Point the web server document root at `public/`.
2. Upload the project, then:
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env      # production values: APP_ENV=production, APP_DEBUG=false, real DB/mail
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force    # optional: demo data — skip on a live store
   php artisan storage:link
   npm ci && npm run build
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan queue:table && php artisan migrate   # only if using database queues
   ```
3. Grant write access to `storage/` and `bootstrap/cache/`.
4. Serve over HTTPS and set `SESSION_SECURE_COOKIE=true`, `APP_URL=https://your-domain.com`.
5. Run a queue worker (`php artisan queue:work --tries=3`) if `QUEUE_CONNECTION=database`, and schedule `php artisan schedule:run` every minute in cron.

**Nginx** front controller:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location ~ \.php$ {
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

### Backups

- **Database:** `mysqldump --single-transaction --routines brada | gzip > brada-$(date +%F).sql.gz` nightly, off-site, tested monthly.
- **Uploads:** back up `storage/app/public` (products, banners, logos, invoices are generated on demand).
- **Configuration:** keep `.env` and `APP_KEY` in a secret manager. Losing `APP_KEY` invalidates sessions and encrypted data.
- **Retention:** 30 daily, 12 monthly copies. Restore into a staging database and run `php artisan migrate --force` before relying on a backup.

### Performance / Lighthouse

Targets from the PRD (Performance ≥ 90, Accessibility ≥ 95, Best practices ≥ 95, SEO ≥ 95 on mobile). The build ships compiled, minified assets, WebP images at three widths, `loading="lazy"` below the fold, preconnected fonts, `noindex` on private pages and a sitemap. Re-run Lighthouse against the deployed storefront after adding real catalog images; large hero images are the main variable.

---

## 9. Data model (ERD summary)

```
users ──< addresses
  │  └─< carts ──< cart_items >── product_variants
  │  └─< orders ──< order_items >── products
  │        │        └──< order_status_histories
  │        └──< payments
  │  └─< wishlists >── products
  │  └─< reviews >── products
  └──< spatie roles/permissions

categories ──< categories (parent_id)
categories ──< products >── brands
products ──< product_images
products ──< product_variants >── colors, sizes >── size_groups
products >──< collections, tags
products ──< stock_movements, restock_alerts

orders >── coupons (by code)
shipping_zones ──< shipping_rates
settings, media, pages, homepage_sections, banners, menus ──< menu_items,
contact_messages, newsletter_subscribers, activity_logs
```

Key constraints: unique `sku`, unique `slug` per product/category/page, unique `cart_id + product_variant_id`, stock decremented with `lockForUpdate()` inside the checkout transaction, and cancellation/return restores stock once (guarded by `orders.restock_done`).

---

## 10. Notes and limitations

- Stock is decremented when the order is **placed** (not when paid); cancellation, refund and return restore it.
- Guest checkout can be disabled in **Settings → Orders**; guests can still track their order for the current session.
- The Arabic translation covers the storefront, validation and status labels; admin screens fall back to English where a translation is not yet provided.
- Invoice and packing-slip PDFs are generated with `dompdf`; Arabic PDF output depends on the available fonts on the server.
