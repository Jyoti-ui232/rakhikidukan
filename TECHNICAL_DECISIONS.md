# Technical Decisions

**Last updated:** 7 December 2026 (Phase 0 – pending owner approval)

---

## 1. Laravel version recommendation

### Environment constraint

Local XAMPP PHP is **8.2.12**. Laravel 13 requires **PHP 8.3+**. Laravel 12 supports **PHP 8.2–8.5**.

PHP 8.2 security support ends **31 December 2026**. Production cPanel PHP version is not yet confirmed.

### Recommendation (pending owner approval)

**Install Laravel 12** (`laravel/laravel` 12.x) now so the project runs on the current XAMPP stack without blocking Phase 1.

**Plan:** when local PHP and cPanel PHP are both 8.3 or 8.4, upgrade the app to Laravel 13 in a dedicated maintenance phase.

Do **not** install Laravel 13 on PHP 8.2. Do **not** upgrade XAMPP PHP without owner approval.

| Option | Laravel | PHP needed | Support notes |
|---|---|---|---|
| A – recommended now | 12.x | 8.2+ | Bug fixes ended Aug 2026; security fixes until Feb 2027 |
| B – preferred long-term | 13.x | 8.3+ | Bug fixes until ~Q3 2027; security until Mar 2028 |

Owner should also confirm the intended cPanel PHP version (8.2, 8.3, or 8.4).

---

## 2. Technical stack

| Layer | Choice | Why |
|---|---|---|
| Backend | Laravel 12 MVC | Matches PHP 8.2, Blade SEO, cPanel |
| PHP | 8.2.12 local | Existing XAMPP |
| Database | MariaDB 10.4 / MySQL 8 on cPanel | XAMPP default; Laravel-supported |
| ORM | Eloquent | Standard, maintainable |
| Auth | Dual guards (`web`, `admin`) + Laravel Fortify-style custom controllers **or** Breeze only for customers if it stays simple | Two user types without mixing tables |
| RBAC | `spatie/laravel-permission` | Configurable roles at module/action level |
| Frontend | Blade + Bootstrap 5 + custom CSS + Alpine.js | Server-rendered, no SPA host requirements |
| Admin UI | Custom Blade admin theme | Inspired by Devbhoomi UX, original implementation |
| Images | GD (`intervention/image` v3) | Thumbnails; Imagick not installed |
| Payments | Official Razorpay PHP SDK | Owner requirement |
| PDF invoices | `barryvdh/laravel-dompdf` | cPanel-friendly, no binary |
| Excel export | `maatwebsite/excel` | Reports |
| Queue | `database` | Works on shared cPanel without Redis |
| Cache | `file` locally, `database` or `file` on cPanel | Redis later if hosting allows |
| Mail | Laravel Mail + SMTP settings in DB/encrypted config | No hardcoded credentials |
| Search (v1) | MySQL FULLTEXT + indexed name/sku | Avoid Meilisearch/Algolia cost |

**Explicitly not used in v1:** Livewire, Inertia, Vue, React, Filament, Nova, Redis, Elasticsearch, WhatsApp/SMS paid APIs.

---

## 3. Packages and why they are needed

Only first-party Laravel plus these extras (to be installed after approval):

| Package | Purpose | Necessary? |
|---|---|---|
| `spatie/laravel-permission` | Admin roles and permissions | Yes – RBAC is a core requirement |
| `intervention/image` | Resize/optimize uploads | Yes – performance and consistent product images |
| `razorpay/razorpay` | Checkout and webhook verification | Yes – payments |
| `barryvdh/laravel-dompdf` | Invoices / packing slips | Yes – order operations |
| `maatwebsite/excel` | CSV/XLSX report export | Yes – admin reports |
| `laravel/pint` (dev) | Code style | Optional but cheap |
| `phpunit/phpunit` (dev) | Automated tests | Yes |

Packages we will **not** add without a later owner request: Spatie Media Library, Scout/Meilisearch, Horizon, Passport, Socialite, Google Maps SDK (address autocomplete can be Phase 14 if a billed API key is approved).

---

## 4. Authentication model

- Table `customers` (or `users` with `type`) for storefront shoppers
- Table `admins` separate from customers
- Email verification, password reset, guest checkout
- Admin login on `/admin/login`, storefront on `/login` and `/register`
- Rate limiting on login, checkout, and webhooks

**Preferred schema:** `users` for customers (Laravel conventions + tests) and `admins` for staff. Permissions attach only to admins.

---

## 5. International commerce

- Countries, currencies, taxes, shipping, payment methods, and product availability are all admin tables.
- `product_country_prices` stores the selling price and optional sale price **per country**. No silent overwrite from exchange rates.
- Exchange rates exist as a helper (“suggest price”) only.
- Session/cookie holds destination country and display currency.
- Orders snapshot: country, currency code, symbol, unit prices, tax, shipping, coupon, exchange rate used (if any).
- Country landing URLs for SEO, e.g. `/send-rakhi-to-india`. Catalogue can stay on shared paths with country context, with canonical tags pointing to the country-aware URL.
- `hreflang` ready via country pages; language remains English in v1.

---

## 6. Inventory

- One `warehouses` row (seeded, not multi-warehouse UI).
- Stock at variant level (`inventory_balances`).
- All movements in `stock_ledger` inside DB transactions.
- Negative stock blocked unless `allow_negative_stock` setting is on.

---

## 7. Email, queues, scheduler

- `QUEUE_CONNECTION=database`
- Mailables + notifications queued
- Notification channel interface: `mail` and `database` now; `sms` / `whatsapp` stubs later
- Email templates editable in admin (Blade-safe placeholders)
- Abandoned cart job via scheduler
- cPanel cron documented in `DEPLOYMENT_GUIDE.md`

---

## 8. Folder structure (after Laravel install)

```
rakhikidukan/
  app/
    Http/Controllers/Storefront/
    Http/Controllers/Admin/
    Http/Requests/
    Http/Middleware/
    Models/
    Policies/
    Services/          Cart, Pricing, Shipping, Inventory, Checkout, Seo
    Notifications/
    Jobs/
    Mail/
  database/migrations/
  database/seeders/
  resources/views/storefront/
  resources/views/admin/
  resources/views/emails/
  public/  (web root on cPanel)
  branding/originals/  (owner assets; do not restyle)
  docs are repo-root markdown files listed in PROJECT_DOCUMENTATION.md
```

---

## 9. Design system (storefront)

- Bootstrap 5 grid
- CSS variables for brand colours
- Header: announcement + utility bar (country, currency, account, wishlist, cart) + logo + search + mega menu
- Cream page background, white cards, maroon header/footer, orange CTAs
- Mobile off-canvas menu
- Admin: light sidebar, cards, tables, badges – original theme, not cloned from another product

---

## 10. Security defaults

- CSRF on all forms
- Hashed passwords
- Encrypted payment keys in `.env` only
- Webhook signature verification
- Validated image uploads (mime, size, dimensions)
- Idempotency key on checkout to prevent duplicate orders
- Activity log for admin mutations
