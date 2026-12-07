# Rakhi Ki Dukan – Project Documentation

**Project:** Rakhi Ki Dukan  
**Type:** International gifting e-commerce platform  
**Status:** Phase 0 complete – awaiting owner approval before Phase 1 implementation  
**Date:** 7 December 2026  
**Repository:** https://github.com/Jyoti-ui232/rakhikidukan  
**Local path (inspected on this machine):** `C:\xampp\htdocs\rakhikidukan`

This is an independent project. GiftBloom and Devbhoomi Naturals must not be copied, reused, or modified.

---

## 1. Purpose

Rakhi Ki Dukan is a production-ready Laravel store for sending rakhi and gifts internationally. The customer storefront should follow the shopping experience of [rakhi.com](https://www.rakhi.com/) (layout, navigation, discovery, cart, checkout, country shopping) without copying their code, trademarks, copyrighted copy, or product images.

The admin panel must give non-technical staff full control of catalogue, country prices, inventory, orders, CMS, SEO, shipping, payments, and notifications.

## 2. Confirmed decisions

| Item | Decision |
|---|---|
| Official name | **Rakhi Ki Dukan** (exact; spaces required in content/docs/branding) |
| Framework | **Laravel 12** (installed: 12.75.0) — not Laravel 13 |
| PHP | **8.2 / 8.2.12** (XAMPP local + cPanel target) |
| Database | MySQL / MariaDB |
| Frontend | Blade, Bootstrap 5, custom CSS, JavaScript, Alpine.js |
| Inventory | Single warehouse |
| Pricing | Manual country-wise product prices |
| Language (v1) | English |
| Hosting | cPanel after owner approval |
| Payments (v1) | Razorpay + Cash on Delivery where enabled |
| Livewire / Inertia / React / Vue | Not used initially |

## 3. Branding

Official colours:

| Name | Hex | Use |
|---|---|---|
| Royal Maroon | `#8B0015` | Header, footer, primary brand |
| Golden Orange | `#F59E0B` | Add to Cart, Buy Now, offers |
| Warm Cream | `#FFF8ED` | Page background |
| Dark Brown | `#30201A` | Headings and body text |
| Pure White | `#FFFFFF` | Cards and content surfaces |

Supplied assets (JPEG, preserved unmodified):

- `branding/originals/logo-rakhikidukan.jpg` – wordmark with rakhi motif
- `branding/originals/favicon-rakhikidukan.jpg` – app-icon “R” with rakhi
- Public copies: `public/images/branding/logo.jpg`, `public/images/branding/favicon.jpg` (same file hashes as originals)

PNG/ICO/SVG versions were not provided. Implementation will use the supplied files; lossless PNG/ICO conversion for transparency and favicon use should only happen after owner confirmation.

## 4. Reference study (rakhi.com)

Rakhi.com is a BigCommerce store focused on rakhi and festival gifts, with destination-country shopping.

**Visible storefront features to reproduce as original Laravel functionality:**

- Announcement bar
- Logo, search (history + popular searches), account, wishlist, cart
- Country / destination shopping (India, Australia, USA, Canada, New Zealand, UK, UAE, South Africa, plus more in content)
- Currency selector (admin-managed)
- Mega-style category navigation: rakhi types, combos, relations, gifts by recipient/relationship, festival collections
- Homepage: hero/carousel, country shortcuts, recently viewed, blog teasers, trust/why-choose, SEO copy
- Category / country landing pages
- Product listing with filters
- Product detail: gallery, price, add to cart, gift message
- Cart, coupons, checkout (guest or account)
- Customer account: orders, tracking, addresses, wishlist
- Footer: collections, country links, policies, contact
- Blog, FAQs, shipping policy, delivery timeline, about
- Structured data (breadcrumb JSON-LD observed)

**Differences we will implement on purpose (owner requirements):**

- Individual country prices
- Razorpay + COD instead of PayPal / Apple Pay / Google Pay initially
- Dynamic admin-managed countries/currencies (not a hardcoded list)
- Single warehouse inventory with stock ledger
- Full CMS homepage sections

**Must not copy:** rakhi.com product photos, trademarked wordmarks, legal entity details, phone numbers, copyrighted marketing copy, or their theme source.

## 5. Architecture summary

Standard Laravel MVC (already scaffolded in-repo for dual auth):

- `app/Http/Controllers` – storefront and admin
- `app/Http/Requests` – validation
- `app/Models` – Eloquent (`User`, `Admin`)
- `app/Services` – pricing, cart, shipping, inventory, payments (planned)
- Dual auth guards: `web` (customers) and `admin`
- Blade layouts: storefront + admin (views mostly not created yet)
- Queue: `database` driver (cPanel-friendly)
- Scheduler: one cPanel cron `* * * * * php artisan schedule:run`
- RBAC: `spatie/laravel-permission` (installed)

International context is session + cookie (`country_id`, `currency_id`) plus crawlable country landing pages. Filter/currency query strings are `noindex` where they would duplicate content.

## 6. Documentation index

1. `PROJECT_DOCUMENTATION.md` (this file)
2. `DATABASE_SCHEMA.md`
3. `DEVELOPMENT_PROGRESS.md`
4. `PENDING_TASKS.md`
5. `TECHNICAL_DECISIONS.md`
6. `DEPLOYMENT_GUIDE.md`
7. `TESTING_REPORT.md`
8. `SEO_IMPLEMENTATION.md`
9. `ADMIN_MODULES.md`

Related inventory (not one of the nine core docs): `STOREFRONT_INVENTORY.md`

Owner-facing Phase 0 report (Project store): `docs/phase-0-technical-report.md`

## 7. Local environment (inspected on this connected machine – 7 Dec 2026)

| Tool | Found on this machine |
|---|---|
| PHP | **8.2.12** (XAMPP, CLI confirmed) |
| Composer | 2.10.3 |
| Node.js | v24.22.3 |
| npm | 11.19.0 |
| Apache | 2.4.58 – **running** (`httpd` processes observed) |
| MariaDB | 10.4.32 – **running** (`mysqld` observed); DB `rakhikidukan` exists with **0 tables** |
| Git | 2.56.0.windows.1 |
| Laravel | **12.75.0** (`php artisan about`) |
| Spatie Permission | 6.25.0 |
| PHP extensions loaded | gd, intl, pdo_mysql (and standard Laravel set) |
| PHP `intl` | **enabled** in `php.ini` (`extension=intl`) |

**Owner-stated (not inferred):** production cPanel PHP **8.2**; stay on Laravel **12**.

## 8. Current codebase snapshot (do not reinstall)

Laravel **is already installed**. Do **not** run `composer create-project` or overwrite the app.

Present: dual-auth controllers/routes/middleware, `admins` + customer field migrations, Spatie permission migration + `RolePermissionSeeder`, Bootstrap 5 + Alpine in `package.json`, branding originals.

Gaps: migrations not applied (0 tables); storefront/admin Blade views mostly missing (only default `welcome.blade.php`); `vite.config.js` still references Tailwind while `package.json` has Bootstrap; `APP_NAME` currently `RakhiKiDukan` (should become **Rakhi Ki Dukan** after approval); default Laravel `README.md` still present.

## 9. Rule for next work

Stop after Phase 0. Wait for owner approval of this foundation and answers in `PENDING_TASKS.md` before Phase 1 implementation work.
