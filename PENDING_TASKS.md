# Pending Tasks – Rakhi Ki Dukan

## Resolved in Phase 1

- Continued on the existing Laravel 12 app. No second project.
- Local migrations applied to empty `rakhikidukan`. Roles, permissions, and Super Admin seeded.
- Bootstrap 5.3 and brand colours are wired. Auth views exist. `APP_NAME` is **Rakhi Ki Dukan**.
- Default country **India**, currency **INR**, guest checkout **enabled**, COD **India only** (`config/commerce.php`). Checkout and payment screens are not built yet.

## Resolved in Phase 2

Storefront announcement, header, mega menu, mobile menu, and footer are on the existing pages. Country/currency controls use the available list only. Logo and favicon were not changed.

## Resolved in Phase 3

Homepage sections, catalogue listing (filter/sort/search/pagination), product detail pages with gallery, additive catalogue tables + demo seeder, newsletter subscribe UI. Search returns real product matches.

## Resolved in Phase 4

Search suggestions, richer filters/sort (including relevance and price range), dedicated no-results page, working session wishlist (add/remove/list), and recently viewed products. Cart still explains that purchase is not open.

## Still open

1. **cPanel PHP** — confirm the host is PHP 8.2 before any deploy. Do not deploy yet.
2. **Logo/favicon format:** JPEGs are in use as supplied. PNG/ICO only if the owner sends them.
3. **Public domain** for canonical URLs.
4. **Razorpay** test/live keys — package + flow installed; set `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` in `.env` for live payment testing.
5. **SMTP** — local mail still uses the log driver (order/payment mailables scaffolded).
6. Google Maps autocomplete: still deferred. Manual addresses in a later phase.
7. Gift wrapping fee and same-day delivery: still unanswered.
8. Legal page copy: owner to supply original text.

## Resolved in Phase 5

Countries, currencies, exchange rates (suggestion only), manual country prices, country availability, DB-backed context selector, and country landings. Full admin CRUD UI waits for Phase 8–9.

## Resolved in Phase 6

Guest + logged-in carts, stock checks, server-side totals, checkout with country/currency/price snapshots, coupon stub, explicit 0.00 shipping/tax/gift-wrap placeholders until admin rates exist.

## Resolved in Phase 7

Account profile + addresses, order history/details/tracking UI, Razorpay server order + signature verify + webhook duplicate protection, COD India / online awaiting payment otherwise, order/payment mail scaffolding. Live gateway testing waits on keys in `.env`.

## Resolved in Phase 8

Admin foundation: real DB dashboard stats, admin user CRUD + roles, profile/password, activity logs, Spatie-protected routes. Additive `activity_logs` migration.

## Resolved in Phase 9

Admin catalogue: categories/products CRUD with images/SKU/SEO, variants + attributes, countries/currencies, manual country prices/availability. `ExchangeRateSuggester` never overwrites prices. Secure uploads under `public/images/uploads`.

## Next, only when asked: Phase 10

Inventory (warehouse, stock ledger). Do not start from leftover Phase 9 work.

## Later (not forgotten)

Phases 8–16 as listed in `DEVELOPMENT_PROGRESS.md`. Advanced: gift cards, loyalty, referrals, wallet, analytics, WhatsApp/SMS.
