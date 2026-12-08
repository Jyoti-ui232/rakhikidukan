# Install – Rakhi Ki Dukan (local)

Laravel 12 / PHP 8.2 / MariaDB or MySQL. Brand name: **Rakhi Ki Dukan**.

## Prerequisites

- PHP 8.2 with extensions: ctype, curl, dom, fileinfo, mbstring, openssl, pdo_mysql, tokenizer, xml, bcmath, gd, zip, intl
- Composer 2, Node.js 20+ (for Vite), MySQL/MariaDB
- XAMPP on Windows is the reference local stack

## Steps

1. Clone or copy the project into the web root (example: `C:\xampp\htdocs\rakhikidukan`).
2. Copy environment file (never commit real secrets):

```bash
copy .env.example .env
php artisan key:generate
```

3. Set DB credentials in `.env` (`DB_DATABASE=rakhikidukan`, user/password). Create an empty database first.
4. Install PHP and JS dependencies:

```bash
composer install
npm install
npm run build
```

5. Run **additive** migrations and seeders (do **not** use `migrate:fresh` / `db:wipe` on shared data):

```bash
php artisan migrate
php artisan db:seed
```

6. Document root / alias must point at `public/` (example URL: `http://localhost/rakhikidukan/public`).
7. Optional local workers:

```bash
php artisan queue:work --tries=3
php artisan schedule:work
```

8. Verify:

```bash
php artisan test
npm run build
```

## Notes

- Uploads live under `public/images/uploads` (no `storage:link` required for catalogue/CMS images).
- Set `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` before seeding Super Admin on a fresh machine.
- Razorpay and SMTP keys stay empty until you are ready to test payments/mail.
