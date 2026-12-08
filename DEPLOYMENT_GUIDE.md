# Deployment Guide – Rakhi Ki Dukan

**Do not deploy to live hosting without explicit owner approval.**

Local first. Production is expected to be cPanel with **PHP 8.2** and **Laravel 12**. Brand display name: **Rakhi Ki Dukan**.

See also: `INSTALL.md`, `PRODUCTION_CHECKLIST.md`, `.env.example` (placeholders only — no real secrets).

---

## Local (XAMPP)

1. Apache + MariaDB/MySQL running; PHP **8.2** with `intl` enabled.
2. Database `rakhikidukan` (utf8mb4). Apply additive migrations only — never `migrate:fresh` on valued data.
3. Document root / alias → `public/` (example: `http://localhost/rakhikidukan/public`).
4. Copy `.env.example` → `.env`, `php artisan key:generate`, configure DB.
5. `composer install` · `npm install` · `npm run build`
6. `php artisan migrate` · `php artisan db:seed` (set `ADMIN_EMAIL` / `ADMIN_PASSWORD` for Super Admin).
7. Queue: `php artisan queue:work --tries=3`
8. Scheduler: `php artisan schedule:work` (or OS task runner calling `schedule:run` every minute)

---

## cPanel layout (guide only — no deploy in this phase)

Typical layout when the owner later approves go-live:

```
~/laravel-app/     (application code outside public_html)
~/public_html/     (Laravel public/ contents; index.php points up to laravel-app)
```

Alternatively point the domain document root at `laravel-app/public`.

### Host requirements

- **PHP 8.2** (not Laravel 13 / not older than 8.2)
- Extensions: ctype, curl, dom, fileinfo, mbstring, openssl, pdo_mysql, tokenizer, xml, bcmath, gd, zip, intl
- Composer 2 via SSH, or deploy a trusted `vendor/` build
- Writable `storage/` and `bootstrap/cache/`
- `post_max_size` / `upload_max_filesize` ≥ 16–32M for product images

### Cron examples (when live)

```
* * * * * php /home/USER/laravel-app/artisan schedule:run >> /dev/null 2>&1
* * * * * php /home/USER/laravel-app/artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
```

Prefer Supervisord/`queue:work` as a long-running worker when the host allows it.

---

## Environment variables (no secrets in git)

Configure only via `.env` on the server. `.env.example` lists keys with **empty** secret values:

| Area | Keys |
|------|------|
| App | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE` |
| DB | `DB_*` |
| Session / cache / queue | `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION` |
| Mail | `MAIL_*` |
| Admin seed | `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` |
| Razorpay | `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` |
| Shipping stub | `SHIPPING_DEFAULT_PROVIDER`, `SHIPPING_HTTP_STUB_*` (keep stub disabled in production) |
| Storefront | `STORE_CONTACT_EMAIL`, social URLs |

Never commit `.env`, API secrets, or webhook secrets.

---

## Backup & restore

**Backup (daily recommended before/after go-live):**

1. Database dump (`mysqldump` / phpMyAdmin export) of the production schema+data.
2. Files: `public/images/uploads/**`, `storage/logs` (optional), any custom `storage/app` files.

**Restore:**

1. Create/empty target DB → import dump.
2. Restore upload files to the same relative paths.
3. Confirm `.env` `APP_KEY` matches the environment that encrypted any data (sessions/cookies).
4. `php artisan config:clear` if needed; do **not** run `migrate:fresh`.

---

## Queue & scheduler

- Order placed, payment received, shipped, and refund notifications use **queued** mailables + database notifications.
- Without a worker, mail stays in the `jobs` table (`QUEUE_CONNECTION=database`).
- Scheduler is reserved for future periodic tasks; still wire `schedule:run` on production so new schedules can ship without host changes.

---

## Payments & courier honesty rules

- Razorpay: server creates orders; checkout signature verify + webhook with duplicate protection. Missing keys → no fake “paid” state.
- Admin refunds record **ledger** rows only unless a real gateway refund API is later integrated.
- Courier: default **manual**. HTTP stub never invents AWB/labels; only stores provider-confirmed payloads when enabled for labs.

---

## Production checklist

Use `PRODUCTION_CHECKLIST.md` as the go-live gate (env, HTTPS, backups, Razorpay webhook, queue worker, security smoke, known limits).

---

## Checklist before any production migrate

- Owner written approval
- Database + uploads backup
- `APP_DEBUG=false` · `APP_ENV=production` · HTTPS
- Razorpay live keys only on live
- Brand display name **Rakhi Ki Dukan**
