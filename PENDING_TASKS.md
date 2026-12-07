# Pending Tasks – Rakhi Ki Dukan

## Blockers (must resolve before Phase 1 implementation)

1. **Owner approval** of Phase 0 architecture (Laravel 12, packages, schema, URL plan, report).
2. **Confirm continue on existing Laravel 12 app** — do not create a second project; finish scaffolding in place.
3. **cPanel PHP** — owner stated **8.2**; reconfirm hosting plan still PHP 8.2 (no Laravel 13).
4. **Official logo/favicon format:** supplied files are JPEG. Confirm we may use these JPEGs as-is, or provide PNG (logo, transparent) and ICO/PNG 32×32 (favicon).
5. **Default destination country and default currency** for first-time visitors.
6. **Public domain** for SEO/canonical planning (placeholder until known).
7. **Razorpay** test key availability (can stub until keys exist; live keys never in git).
8. **SMTP** provider for local mail testing (log driver acceptable in local — already configured).
9. **Display name in app config:** change `APP_NAME` from `RakhiKiDukan` to **Rakhi Ki Dukan** after approval (`.env` / `.env.example`).

## Resolved / observed on this machine (not blockers)

- MySQL and Apache **are running** (as of Phase 0 re-inspection).
- PHP `intl` **is enabled**.
- Database `rakhikidukan` exists (root / empty password as in `.env`); **0 tables** until migrations run after approval.
- Laravel 12.75.0 already installed.

## Open product questions

- Guest checkout: recommended **yes** (rakhi.com supports it). Confirm.
- Google Maps address autocomplete: rakhi.com uses it; this is a paid API. Recommend **manual address forms in v1**.
- COD countries: which countries allow COD at launch?
- Gift wrapping fee: flat, per item, or per country?
- Same-day / scheduled delivery: enable from day one or Phase 14?
- Legal pages copy (privacy, terms, shipping, refunds): owner to supply original text.

## After approval – Phase 1 (on existing app)

- Do **not** run `composer create-project`
- Run migrations + seed roles/permissions + super admin
- Fix Vite/CSS: remove Tailwind leftovers; wire Bootstrap 5 + brand CSS variables
- Create missing Blade views referenced by existing controllers (`storefront.*`, `admin.*`)
- Set `APP_NAME="Rakhi Ki Dukan"`
- `php artisan storage:link`
- Feature tests for customer/admin login

## Later (not forgotten)

Phases 2–16 as listed in `DEVELOPMENT_PROGRESS.md`. Advanced: gift cards, loyalty, referrals, wallet, analytics, WhatsApp/SMS.
