# Technical Decisions – Rakhi Ki Dukan

**Last updated:** 7 December 2026 (Phase 0 – owner corrections applied; awaiting approval to proceed)

---

## 1. Laravel version (confirmed)

### Environment constraint

Local XAMPP PHP on this machine is **8.2.12**. Owner target for local and cPanel is **PHP 8.2**. Laravel 12 supports **PHP 8.2–8.5**. Laravel 13 requires PHP 8.3+ and is **out of scope**.

### Decision

**Use Laravel 12 only.** The repository already has `laravel/framework` **v12.75.0**. Do not install or migrate to Laravel 13.

| Option | Status |
|---|---|
| Laravel 12.x on PHP 8.2 | **Selected** – installed and required by owner |
| Laravel 13.x | **Rejected** for this project |

PHP 8.2 security support ends **31 December 2026**. That is an operational note for hosting/security planning; it does **not** change the Laravel 12 decision unless the owner later revises PHP and framework targets.

---

## 2. Technical stack

| Layer | Choice | Why |
|---|---|---|
| Backend | Laravel 12 MVC | Matches PHP 8.2, Blade SEO, cPanel |
| PHP | 8.2.12 local / 8.2 cPanel | Owner requirement |
| Database | MariaDB 10.4 local / MySQL on cPanel | XAMPP default; Laravel-supported |
| ORM | Eloquent | Standard, maintainable |
| Auth | Dual guards (`web`, `admin`) with custom controllers | Two user types without mixing tables — scaffolding already present |
| RBAC | `spatie/laravel-permission` | Configurable roles at module/action level — already installed |
| Frontend | Blade + Bootstrap 5 + custom CSS + Alpine.js | Server-rendered, no SPA host requirements |
| Admin UI | Custom Blade admin theme | Inspired by Devbhoomi UX look/feel only — original implementation, no code reuse |
| Images | GD (`intervention/image` v3) | Thumbnails; Imagick not required |
| Payments | Official Razorpay PHP SDK | Owner requirement |
| PDF invoices | `barryvdh/laravel-dompdf` | cPanel-friendly, no binary |
| Excel export | `maatwebsite/excel` | Reports |
| Queue | `database` | Works on shared cPanel without Redis |
| Cache | `database` (current `.env`) / `file` fallback | Redis later if hosting allows |
| Mail | Laravel Mail + SMTP settings in DB/encrypted config | No hardcoded credentials |
| Search (v1) | LIKE on name/sku/description + category match; relevance ordering; JSON suggestions | Avoid Meilisearch/Algolia cost; FULLTEXT optional later |
| Wishlist / recently viewed (Phase 4) | Session product id lists | Works for guests before account sync; DB tables later |

**Explicitly not used in v1:** Livewire, Inertia, Vue, React, Filament, Nova, Redis, Elasticsearch, WhatsApp/SMS paid APIs.

---

## 3. Packages

### Already installed (composer)

| Package | Purpose |
|---|---|
| `laravel/framework` ^12.0 (12.75.0) | Application framework |
| `laravel/tinker` | REPL |
| `spatie/laravel-permission` ^6.25 | Admin RBAC |
| Dev: pint, sail, pail, phpunit, faker, mockery, collision | Tooling |

### Installed in Phase 7

| Package | Purpose |
|---|---|
| `razorpay/razorpay` ^2.9 | Checkout order create, payment + webhook signature verification |

### Planned after approval (not yet installed)

| Package | Purpose | Necessary? |
|---|---|---|
| `intervention/image` | Resize/optimize uploads | Yes |
| `barryvdh/laravel-dompdf` | Invoices / packing slips | Yes |
| `maatwebsite/excel` | CSV/XLSX report export | Yes |

Packages we will **not** add without a later owner request: Spatie Media Library, Scout/Meilisearch, Horizon, Passport, Socialite, Google Maps SDK (address autocomplete can be Phase 14 if a billed API key is approved).

### Frontend packages (`package.json`)

Present: `bootstrap` ^5.3.9, `alpinejs` ^3.17.6, `@popperjs/core`, Vite 7, `laravel-vite-plugin`.

**Done in Phase 1:** `vite.config.js` no longer loads Tailwind. `resources/css/app.css` imports Bootstrap 5.3 and sets brand colours `#8B0015`, `#F59E0B`, `#FFF8ED`, `#30201A`, and `#FFFFFF`. The unused Laravel `welcome.blade.php` still contains its original Tailwind markup and is not routed.

---

## 4. Authentication model

- Table `users` for storefront customers (Laravel conventions)
- Table `admins` separate for staff
- Email verification, password reset, guest checkout (guest checkout recommended; confirm in PENDING_TASKS)
- Admin login on `/admin/login`, storefront on `/login` and `/register`
- Rate limiting on login/register already wired in `AppServiceProvider`
- Middleware: `user.active`, `admin.active`, Spatie `role` / `permission`

Permissions attach only to admins (`guard_name = admin`).

---

## 5. International commerce

- Countries, currencies, taxes, shipping, payment methods, and product availability are all admin tables.
- `product_country_prices` stores the selling price and optional sale price **per country**. No silent overwrite from exchange rates.
- Exchange rates exist as a helper (“suggest price”) only.
- Phase 1 defaults live in `config/commerce.php`: India (`IN`), INR, guest checkout enabled, COD country list `['IN']`. Phase 5 adds admin-ready country/currency tables; storefront reads active rows (config fallback if empty). Full admin CRUD UI waits for Phase 8–9.
- Session holds destination country (`storefront.country_iso2`) and display currency (`storefront.currency_code`).
- Orders snapshot: country, currency code, symbol, unit prices, tax, shipping, coupon, exchange rate used (if any).
- Country landing URLs for SEO, e.g. `/send-rakhi-to-india`.
- `hreflang` ready via country pages; language remains English in v1.

---

## 6. Inventory

- One `warehouses` row (seeded, not multi-warehouse UI).
- Stock at variant level (`inventory_balances`).
- All movements in `stock_ledger` inside DB transactions.
- Negative stock blocked unless `allow_negative_stock` setting is on.

---

## 7. Email, queues, scheduler

- `QUEUE_CONNECTION=database` (already in `.env.example`)
- Mailables + notifications queued
- Notification channel interface: `mail` and `database` now; `sms` / `whatsapp` stubs later
- Email templates editable in admin (Blade-safe placeholders)
- Abandoned cart job via scheduler
- cPanel cron documented in `DEPLOYMENT_GUIDE.md`

---

## 8. Folder structure (current + planned)

```
rakhikidukan/
  app/
    Http/Controllers/Storefront/   (auth + home present)
    Http/Controllers/Admin/        (auth + dashboard present)
    Http/Requests/
    Http/Middleware/               (active user/admin)
    Models/                        (User, Admin)
    Policies/                      (planned)
    Services/                      (planned: Cart, Pricing, Shipping, Inventory, Checkout, Seo)
    Notifications/ Jobs/ Mail/     (planned)
  database/migrations/             (users/cache/jobs + permission + admins + customer fields)
  database/seeders/                (RolePermissionSeeder present; DatabaseSeeder still sample)
  resources/views/storefront/      (MISSING – controllers already reference them)
  resources/views/admin/           (MISSING)
  resources/views/emails/          (planned)
  public/                          (web root; branding copies present)
  branding/originals/              (owner assets; do not restyle)
  *.md                             (nine core project docs at repo root)
```

---

## 9. Design system (storefront)

- Bootstrap 5 grid
- CSS variables for brand colours (`#8B0015`, `#F59E0B`, `#FFF8ED`, `#30201A`, `#FFFFFF`)
- Header: announcement + utility bar (country, currency, account, wishlist, cart) + logo + search + mega menu
- Cream page background, white content surfaces, maroon header/footer, orange CTAs
- Mobile off-canvas menu
- Admin: light sidebar, tables, badges – original theme

Brand display name everywhere: **Rakhi Ki Dukan**.

Phase 2 chrome reads `config/storefront.php` for the announcement and menu labels, and `StorefrontContext` for the country and currency list. Phase 5 loads that list from active `countries` / `currencies` rows. Phase 3 menu children link to category slugs; interim `product_prices` remain, while selling prices resolve from `product_country_prices` with `product_country_availability`. Phase 4 discovery adds session wishlist and recently viewed plus search suggestions under `config/storefront.php` `discovery`. Exchange rates feed `ExchangeRateSuggester` only (never overwrite manual prices).

---

## 10. Security defaults

- CSRF on all forms
- Hashed passwords
- Encrypted payment keys in `.env` only
- Webhook signature verification
- Validated image uploads (mime, size, dimensions)
- Idempotency key on checkout to prevent duplicate orders
- Activity log for admin mutations
