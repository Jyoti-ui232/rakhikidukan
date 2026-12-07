# RakhiKiDukan – Project Documentation

**Project:** RakhiKiDukan  
**Type:** International gifting e-commerce platform  
**Status:** Phase 0 complete – awaiting owner approval before Laravel installation  
**Date:** 7 December 2026  
**Local path:** `C:\xampp\htdocs\rakhikidukan`

This is an independent project. GiftBloom and Devbhoomi Naturals must not be copied, reused, or modified.

---

## 1. Purpose

RakhiKiDukan is a production-ready Laravel store for sending rakhi and gifts internationally. The customer storefront should follow the shopping experience of [rakhi.com](https://www.rakhi.com/) (layout, navigation, discovery, cart, checkout, country shopping) without copying their code, trademarks, copyrighted copy, or product images.

The admin panel must give non-technical staff full control of catalogue, country prices, inventory, orders, CMS, SEO, shipping, payments, and notifications.

## 2. Confirmed decisions

| Item | Decision |
|---|---|
| Name | RakhiKiDukan |
| Framework | Laravel (version: see TECHNICAL_DECISIONS.md) |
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

Supplied assets (JPEG, as provided in Cursor):

- `branding/originals/logo-rakhikidukan.jpg` – wordmark with rakhi motif
- `branding/originals/favicon-rakhikidukan.jpg` – app-icon “R” with rakhi

These files are stored exactly as supplied. PNG/ICO/SVG versions were not provided. Implementation will use the supplied files; a lossless PNG/ICO conversion for transparency and favicon use should only happen after owner confirmation.

## 4. Reference study (rakhi.com)

Rakhi.com is a BigCommerce store focused on rakhi and festival gifts, with destination-country shopping.

**Visible storefront features to reproduce as original Laravel functionality:**

- Announcement bar
- Logo, search (history + popular searches), account, wishlist, cart
- Country / destination shopping (India, Australia, USA, Canada, New Zealand, UK, UAE, South Africa, plus more in content)
- Currency selector (`setCurrencyId` on the reference; ours will be admin-managed)
- Mega-style category navigation: rakhi types, combos, relations, gifts by recipient/relationship, festival collections
- Homepage: hero/carousel, country shortcuts, recently viewed, blog teasers, trust/why-choose, SEO copy
- Category / country landing pages (`/rakhi-to-india/`, `/rakhi/`, festival pages)
- Product listing with filters (best seller, set size, relation, material)
- Product detail: gallery, price, add to cart, gift message
- Cart, coupons, checkout (guest or account)
- Customer account: orders, tracking, addresses, wishlist
- Footer: collections, country links, policies, contact
- Blog, FAQs, shipping policy, delivery timeline, about
- Structured data (breadcrumb JSON-LD observed)

**Differences we will implement on purpose (owner requirements):**

- Individual country prices (rakhi.com charges in AUD; bank conversion handles the rest)
- Razorpay + COD instead of PayPal / Apple Pay / Google Pay initially
- Dynamic admin-managed countries/currencies (not a hardcoded list)
- Single warehouse inventory with stock ledger
- Full CMS homepage sections

**Must not copy:** rakhi.com product photos, trademarked wordmarks, legal entity details, phone numbers, copyrighted marketing copy, or their theme source.

## 5. Architecture summary

Standard Laravel MVC:

- `app/Http/Controllers` – storefront and admin
- `app/Http/Requests` – validation
- `app/Models` – Eloquent
- `app/Services` – pricing, cart, shipping, inventory, payments
- `app/Policies` – admin RBAC
- Dual auth guards: `web` (customers) and `admin`
- Blade layouts: storefront + admin
- Queue: `database` driver (cPanel-friendly)
- Scheduler: one cPanel cron `* * * * * php artisan schedule:run`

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

## 7. Local environment (inspected 7 Dec 2026)

| Tool | Found |
|---|---|
| PHP | 8.2.12 (XAMPP, `C:\xampp\php\php.exe`) |
| Composer | 2.10.3 |
| Node.js | v24.21.0 |
| npm | 11.19.0 |
| Apache | 2.4.58 (not running at inspection) |
| MariaDB | 10.4.32 (`C:\xampp\mysql\bin`) – **not running** at inspection |
| Git | 2.56.0 |
| PHP extensions loaded | bcmath, ctype, curl, dom, fileinfo, gd, json, mbstring, openssl, pdo_mysql, tokenizer, xml, zip, exif |
| PHP `intl` | DLL present, **disabled** in `php.ini` |
| OPcache | DLL present, **disabled** |

## 8. Rule for next work

Do not install Laravel or create the database until the owner approves the Phase 0 technical foundation and answers the open questions in `PENDING_TASKS.md`.
