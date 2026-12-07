# Pending Tasks

## Blockers (must resolve before Phase 1)

1. **Owner approval** of Phase 0 architecture (Laravel 12, packages, schema, URL plan).
2. **Start XAMPP MySQL and Apache** – both were stopped on 7 Dec 2026.
3. **Confirm cPanel PHP version** (8.2 / 8.3 / 8.4). If production is 8.3+, consider upgrading local PHP and using Laravel 13.
4. **Enable PHP `intl`** in `C:\xampp\php\php.ini` (approval to edit php.ini).
5. **Official logo/favicon format:** supplied files are JPEG. Confirm we may use these JPEGs as-is, or provide PNG (logo, transparent) and ICO/PNG 32×32 (favicon).
6. **Database name and local MySQL credentials** (default XAMPP `root` / empty password assumed unless told otherwise).
7. **Default destination country and default currency** for first-time visitors.
8. **Public domain** for SEO/canonical planning (placeholder until known).
9. **Razorpay** test key availability (can stub until keys exist; live keys never in git).
10. **SMTP** provider for local mail testing (log driver acceptable in local).

## Open product questions

- Guest checkout: recommended **yes** (rakhi.com supports it). Confirm.
- Google Maps address autocomplete: rakhi.com uses it; this is a paid API. Recommend **manual address forms in v1**.
- COD countries: which countries allow COD at launch?
- Gift wrapping fee: flat, per item, or per country?
- Same-day / scheduled delivery: enable from day one or Phase 14?
- Legal pages copy (privacy, terms, shipping, refunds): owner to supply original text.

## After approval – Phase 1

- Enable intl (if approved)
- Create MySQL database `rakhikidukan`
- `composer create-project laravel/laravel` 12.x in the project directory (or install into a temp dir and move, without deleting owner docs/branding)
- Configure `.env`, guards, Bootstrap 5, brand CSS variables
- Admin + customer auth scaffolding
- Seed super admin
- Feature tests for login

## Later (not forgotten)

Phases 2–16 as listed in DEVELOPMENT_PROGRESS.md. Advanced: gift cards, loyalty, referrals, wallet, analytics, WhatsApp/SMS.
