# Deployment Guide – Rakhi Ki Dukan

**Do not deploy to live hosting without explicit owner approval.**

Local first. Production is expected to be cPanel with **PHP 8.2** and **Laravel 12**.

---

## Local (XAMPP) – inspected on this machine 7 Dec 2026

1. Apache 2.4.58 and MariaDB 10.4.32 were **running** during Phase 0 re-inspection (`httpd`, `mysqld`).
2. PHP **8.2.12**; `extension=intl` is enabled in `C:\xampp\php\php.ini`.
3. Database `rakhikidukan` already exists (utf8mb4 expected). Tables: **none yet** — run migrations only after owner approval.
4. Laravel `public` directory is the document root / alias target:
   - Dev URL: `http://localhost/rakhikidukan/public`
5. `.env` exists locally (never commit). Copy from `.env.example` on fresh machines.
6. After approval: `php artisan key:generate` (if needed), `php artisan migrate`, `php artisan db:seed`
7. Queue worker (local): `php artisan queue:work --tries=3`
8. Scheduler (local): `php artisan schedule:work` or Windows Task Scheduler equivalent
9. Assets: after Bootstrap/Vite fix, `npm install` && `npm run build`
10. `php artisan storage:link` (currently not linked)

## cPanel (when approved)

Typical layout:

```
~/laravel-app/     (code outside public_html)
~/public_html/     (contents of Laravel public/ + index.php pointing up)
```

Alternatively keep the app in `public_html` and point the domain document root to `public`.

Requirements (owner-aligned):

- **PHP 8.2** (Laravel 12 — not Laravel 13)
- Extensions: ctype, curl, dom, fileinfo, mbstring, openssl, pdo_mysql, tokenizer, xml, bcmath, gd, zip, intl
- Composer 2 via SSH, or deploy `vendor/` from a trusted build
- Writable `storage/` and `bootstrap/cache/`
- Cron: `* * * * * php /home/USER/laravel-app/artisan schedule:run`
- Queue: `queue:work` via Supervisord if available; otherwise a cron every minute: `php artisan queue:work --stop-when-empty --tries=3`

PHP `post_max_size` / `upload_max_filesize` should be at least 16–32M for product images.

## Secrets

`.env` only: `APP_KEY`, DB, Razorpay key/secret, SMTP, webhook secret.  
`.gitignore` must include `.env`, `/storage/*.key`.

## Backup

Daily DB dump + `storage/app` (images). Document restore steps before go-live (Phase 16).

## Checklist before any production migrate

- Owner written approval
- Database backup
- `APP_DEBUG=false`
- `APP_ENV=production`
- HTTPS
- Razorpay live keys only on live
- Brand display name **Rakhi Ki Dukan**
