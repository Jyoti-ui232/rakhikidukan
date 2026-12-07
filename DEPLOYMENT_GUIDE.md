# Deployment Guide

**Do not deploy to live hosting without explicit owner approval.**

Local first. Production is expected to be cPanel.

---

## Local (XAMPP)

1. Start Apache and MySQL from the XAMPP Control Panel.  
   At Phase 0 inspection both were **stopped**. MariaDB 10.4.32 is installed at `C:\xampp\mysql`.
2. Enable `extension=intl` in `C:\xampp\php\php.ini` (DLL already present). Restart Apache.
3. Create database `rakhikidukan` in phpMyAdmin (utf8mb4) **after owner approval**.
4. Laravel `public` directory should be the document root, or use an Apache alias:
   - Dev URL target: `http://localhost/rakhikidukan/public`
5. Copy `.env.example` to `.env`. Never commit `.env`.
6. `php artisan key:generate`
7. `php artisan migrate` (local only, after approval)
8. Queue worker (local): `php artisan queue:work --tries=3`
9. Scheduler (local): `php artisan schedule:work` or Windows Task Scheduler equivalent

## cPanel (when approved)

Typical layout:

```
~/laravel-app/     (code outside public_html)
~/public_html/     (contents of Laravel public/ + index.php pointing up)
```

Alternatively keep the app in `public_html` and point the domain document root to `public`.

Requirements to confirm with the host:

- PHP 8.2+ (8.3+ if Laravel 13 is chosen)
- Extensions: ctype, curl, dom, fileinfo, mbstring, openssl, pdo_mysql, tokenizer, xml, bcmath, gd, zip, intl
- Composer 2 via SSH, or deploy `vendor/` from CI
- Writable `storage/` and `bootstrap/cache/`
- Cron: `* * * * * php /home/USER/laravel-app/artisan schedule:run`
- Queue: `queue:work` via Supervisord if available; otherwise a cron every minute: `php artisan queue:work --stop-when-empty --tries=3`

PHP `post_max_size` / `upload_max_filesize` should be at least 16–32M for product images. Local php.ini currently has `upload_max_filesize=45M` and `post_max_size=40M` (post should be ≥ upload; this mismatch should be fixed locally).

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
