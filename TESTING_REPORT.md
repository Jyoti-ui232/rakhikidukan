# Testing Report – Rakhi Ki Dukan

Phase 0 is documentation and inspection only. Automated product tests are not yet meaningful beyond Laravel’s default example tests.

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

No auth/catalogue/order feature tests yet. Controllers for login exist; Blade views are missing, so end-to-end HTTP tests would fail until Phase 1 views land.

## Planned automated tests (PHPUnit)

- Authentication (customer register/login/verify/reset; admin login)
- Admin authorization (forbidden without permission)
- Product, category, country, currency CRUD
- Country-wise price resolution (no fallback overwrite of manual prices)
- Cart add/update/remove, coupon, stock check
- Checkout order creation and price snapshot
- Razorpay signature verification (fake payload)
- Inventory ledger and blocked negative stock
- Shipping rate selection
- Coupon restrictions
- Return/refund status changes
- Mail fake for order confirmation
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
