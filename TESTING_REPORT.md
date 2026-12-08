# Testing Report – Rakhi Ki Dukan

Phase 1–7 storefront tests passed on this machine (`53` passed, `358` assertions). Live Razorpay key testing is still pending.

## Principle

A feature is not complete until the happy path works, important failures are handled, and automated tests exist for the cases listed below.

## Environment (this machine)

| Item | Value |
|---|---|
| PHP | 8.2.12 |
| Laravel | 12.75.0 |
| PHPUnit | ^11.5 (via Composer) |
| Command | `php artisan test` / `composer test` |

## Existing tests

- `tests/Unit/ExampleTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Feature/AuthenticationTest.php`
- `tests/Feature/SuperAdminSeederTest.php`
- `tests/Feature/StorefrontChromeTest.php`
- `tests/Feature/StorefrontCatalogueTest.php`
- `tests/Feature/StorefrontDiscoveryTest.php`
- `tests/Feature/StorefrontInternationalTest.php`
- `tests/Feature/StorefrontCartCheckoutTest.php`
- `tests/Feature/StorefrontAccountTest.php`
- `tests/Feature/StorefrontPaymentsTest.php`

## Planned automated tests (PHPUnit)

- Authentication (customer register/login/verify/reset; admin login) *(covered)*
- Admin authorization (forbidden without permission) *(covered)*
- Product, category, country, currency CRUD
- Country-wise price resolution (no fallback overwrite of manual prices) *(Phase 5 covered)*
- Cart add/update/remove, coupon, stock check *(Phase 6 covered)*
- Checkout order creation and price snapshot *(Phase 6 covered)*
- Account profile/addresses/order history *(Phase 7 covered)*
- Razorpay signature verification + webhook duplicate protection *(Phase 7 covered with mocks)*
- Inventory ledger and blocked negative stock
- Shipping rate selection
- Coupon restrictions
- Return/refund status changes
- Mail fake for order confirmation *(Phase 7 covered)*
- SEO meta on product/category show
- Settings read from DB not hardcoded countries

## Manual journeys (each relevant phase)

1. Browse country landing → listing → product → add to cart → checkout → paid/COD order
2. Admin: create product with two country prices → see correct price after switching country
3. Receive purchase → stock in → sell → ledger balances
4. Dispatch with tracking → customer sees tracking
5. Mobile header, mega menu, cart drawer
6. 404 and redirect
7. Branding: logo/favicon render as supplied **Rakhi Ki Dukan** assets

## Results

| Date | Scope | Result |
|---|---|---|
| 2026-12-07 | Phase 0 | Inspection only – no feature QA; Laravel 12 app present; DB empty |
| 2026-12-07 | Phase 1 | `php artisan test`: 14 passed, 62 assertions. Apache: home, login, admin login, and Super Admin sign-in to `/admin` returned 200. |
| 2026-12-07 | Phase 2 | `php artisan test`: 17 passed, 93 assertions. Chrome checks at 1440px, 768px, and 390px. Customer and admin login still succeed. |
| 2026-12-07 | Phase 3 | `php artisan test`: 23 passed, 134 assertions. `npm run build` exit 0. Homepage, catalogue, PDP, search, and newsletter covered. |
| 2026-12-08 | Phase 4 | `php artisan test`: 29 passed, 190 assertions. `npm run build` exit 0. Suggestions, filters, wishlist, recently viewed covered. |
| 2026-12-08 | Phase 5 | `php artisan test`: 35 passed, 228 assertions. `npm run build` exit 0. Countries/currencies, country prices, availability, landings, FX suggestion covered. |
