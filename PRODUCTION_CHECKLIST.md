# Production checklist – Rakhi Ki Dukan

**Do not deploy without explicit owner approval.** This checklist is preparation only.

## Environment

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL` = public HTTPS URL
- [ ] `APP_KEY` set (unique per environment)
- [ ] `APP_NAME="Rakhi Ki Dukan"`
- [ ] `APP_TIMEZONE=Asia/Kolkata`
- [ ] Session: `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true` on HTTPS
- [ ] `QUEUE_CONNECTION=database` (or Redis) with a running worker
- [ ] `CACHE_STORE=database` (or Redis)
- [ ] Mail: real SMTP (not `log`) with verified from-address
- [ ] No secrets committed; `.env` only on the server

## Database & backups

- [ ] MySQL/MariaDB utf8mb4 database ready
- [ ] Full DB dump taken **before** any migrate
- [ ] Backup `public/images/uploads` and `storage/`
- [ ] Restore drill documented (import dump + restore uploads)

## Application

- [ ] PHP **8.2** on cPanel/host confirmed
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm ci` && `npm run build` (commit or upload `public/build`)
- [ ] `php artisan migrate --force` (additive only; never `migrate:fresh` in production)
- [ ] `php artisan config:cache` / `route:cache` / `view:cache`
- [ ] Document root → Laravel `public/`
- [ ] HTTPS + redirect HTTP→HTTPS

## Payments & courier

- [ ] Razorpay **live** keys only on live: `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`
- [ ] Webhook URL `https://YOUR_DOMAIN/webhooks/razorpay` registered; signature verified server-side
- [ ] Never mark orders paid without verify/webhook success
- [ ] Courier remains `SHIPPING_DEFAULT_PROVIDER=manual` unless a real provider is configured; HTTP stub disabled in production (`SHIPPING_HTTP_STUB_ENABLED=false`)
- [ ] Admin refunds are ledger-only unless a real Razorpay refund API is added later

## Queue & scheduler

- [ ] Cron every minute: `php artisan schedule:run`
- [ ] Queue worker: Supervisord/`queue:work` **or** minute cron `queue:work --stop-when-empty --tries=3`
- [ ] Order/payment/shipping/refund mails use queued mailables — worker must run

## Security smoke

- [ ] Admin and customer guards separated; Spatie permissions enforced
- [ ] CSRF on web forms; webhook CSRF exception only for Razorpay
- [ ] Uploads mime/size limited (JPEG/PNG/WebP/GIF ≤ 5 MB)
- [ ] CMS HTML sanitized (no script/handlers)
- [ ] Login/register/contact/checkout throttles active

## SEO / storefront

- [ ] `/sitemap.xml` and `/robots.txt` reachable
- [ ] Canonical `APP_URL` correct
- [ ] Branding assets unchanged (logo/favicon as supplied)

## Known limits (accept before go-live)

- Gift cards, loyalty, referrals, wallet, WhatsApp/SMS: not built
- Google Maps address autocomplete: deferred
- Legal page copy: owner-supplied
- Header mega-menu still largely config-driven
- Inventory report CSV is a **current snapshot**, not historical
- No invented payment/courier success in code paths
