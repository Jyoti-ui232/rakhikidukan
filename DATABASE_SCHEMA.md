# Database Schema – Rakhi Ki Dukan (Phase 0 design)

MariaDB 10.4 / MySQL 8. InnoDB, utf8mb4. Money columns: `DECIMAL(12,2)` unless a currency needs more precision (`currencies.decimal_places`). Do not store historical order amounts only as live product prices.

Soft deletes where the record is referenced by orders. Hard delete only when safe (unused coupons, draft CMS, unused countries with no orders).

**Inspection note (this machine, 7 Dec 2026):** database `rakhikidukan` exists with **0 tables**. Migrations are written but not yet applied. Apply only after Phase 0 approval.

This file is the logical design source of truth for upcoming migrations (Phases 1–10) beyond the auth/permission migrations already in the repo.

---

## Already migrated in code (not yet applied to DB)

Laravel defaults: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

Project additions (migration files present):

- `users`: `phone`, `status`, `deleted_at`
- `admins` + `admin_password_reset_tokens`
- Spatie permission tables (`roles`, `permissions`, pivots)

---

## Identity and access

**users** – customers  
id, name, email unique, password, phone, email_verified_at, status, remember_token, timestamps, softDeletes

**admins**  
id, name, email unique, password, status, last_login_at, remember_token, timestamps, softDeletes

**roles, permissions, model_has_roles, model_has_permissions, role_has_permissions**  
Spatie tables (`guard_name` = `admin` for staff RBAC).

**addresses**  
id, user_id nullable, type (billing/shipping), first_name, last_name, phone, line1, line2, city, state, postal_code, country_id, is_default, timestamps

**password_reset_tokens, sessions** – Laravel defaults.  
**admin_password_reset_tokens** – admin broker.

---

## International

**countries**  
id, name, iso2 unique, iso3, phone_code, flag_path, default_currency_id, is_default, is_active, shipping_enabled, tax_enabled, contact_email, contact_phone, delivery_estimate_min_days, delivery_estimate_max_days, sort_order, timestamps

**currencies**  
id, name, code unique (INR, USD), symbol, decimal_places, is_default, is_active, timestamps

**exchange_rates**  
id, from_currency_id, to_currency_id, rate DECIMAL(18,8), source (manual/api), fetched_at, timestamps  
Unique (from, to) for current rate; history can be `exchange_rate_histories`.

**country_settings** (optional 1:1 extras)  
country_id, banner_id, meta JSON for contact/tax notes

**taxes**  
id, country_id, name, rate DECIMAL(8,4), included_in_price boolean, is_active

---

## Catalogue

**categories**  
id, parent_id nullable, name, slug unique, image, banner, description, sort_order, is_active, seo fields, timestamps, softDeletes

**products**  
id, name, slug unique, sku unique nullable, barcode, short_description, description, specification JSON/text, purchase_cost DECIMAL(12,2) nullable, is_featured, is_active, gift_wrap_available, requires_shipping, seo fields, timestamps, softDeletes

**product_variants**  
id, product_id, sku unique, barcode, name (e.g. “Set of 2”), options JSON, is_default, is_active, timestamps, softDeletes

**product_images**  
id, product_id, variant_id nullable, path, alt, sort_order, is_primary

**product_country_prices**  
id, product_id, variant_id nullable, country_id, currency_id, regular_price, sale_price nullable, sale_starts_at, sale_ends_at, unique (variant, country)

**Phase 3 interim (kept):** `product_prices` stores `country_iso2` + `currency_code`. Phase 5 copies these onto `product_country_prices` without overwriting existing manual rows; storefront pricing prefers `product_country_prices`. Variants are not required for demo products.

**product_country_availability**  
product_id, country_id, is_available

**category_product** – pivot with sort_order

**reviews**  
id, product_id, user_id, order_id nullable, rating, title, body, status (pending/approved), timestamps

---

## Inventory (single warehouse)

**warehouses**  
id, name, is_default, address fields, is_active

**inventory_balances**  
id, warehouse_id, product_id, variant_id, qty_on_hand, qty_reserved, low_stock_threshold, unique (warehouse, variant)

**stock_ledger**  
id, warehouse_id, variant_id, type (in, out, adjustment, purchase, return, sale, cancel), qty_change, qty_after, unit_cost nullable, reference_type, reference_id, notes, admin_id, created_at

**suppliers**  
id, name, email, phone, address, status, timestamps

**purchases**  
id, supplier_id, warehouse_id, status (draft, ordered, received, cancelled), ordered_at, received_at, notes, totals

**purchase_items**  
id, purchase_id, variant_id, qty_ordered, qty_received, unit_cost

**supplier_payments**  
id, supplier_id, purchase_id nullable, amount, method, paid_at, notes

---

## Cart and orders

**carts**  
id, user_id nullable, session_id (storefront cart token), country_id, currency_id, coupon_id nullable, timestamps

**cart_items**  
id, cart_id, product_id (interim until variants), qty, gift_message, gift_wrap boolean, unit_price_snapshot nullable

**Phase 6 note:** `products.stock_qty` is nullable interim stock (null = unlimited until Phase 10 inventory). Shipping/tax use `shipping_methods` / `shipping_rates` / `tax_rates` when present; otherwise checkout charges explicit config placeholder 0.00.

**wishlists**  
id, user_id, variant_id, unique (user, variant)

**Phase 4 interim:** storefront wishlist is session-based (`storefront.wishlist_product_ids`) against `products.id` because variants and account wishlist sync are later. Persist to `wishlists` when customer account wishlist work starts.

**coupons**  
id, code unique, type (percent/fixed), value, min_order, max_discount, usage_limit, usage_per_customer, starts_at, ends_at, is_active

**coupon_country, coupon_product, coupon_category** – restriction pivots

**orders**  
id, order_number unique, user_id nullable, guest_email, status, payment_status, payment_method, razorpay_order_id nullable unique, country_id, currency_code, currency_symbol, exchange_rate_used nullable, subtotal, discount, shipping, tax, gift_wrap_total, grand_total, coupon_code snapshot, billing JSON snapshot, shipping JSON snapshot, gift_message, delivery_date nullable, notes, tracking_number/courier/url nullable, idempotency_key, placed_at, paid_at nullable, timestamps, softDeletes

**order_items**  
id, order_id, product_id, variant_id, name snapshot, sku snapshot, qty, unit_price, tax, discount, total, options JSON

**payments**  
id, order_id, gateway (razorpay/cod), amount, currency, status, gateway_order_id, gateway_payment_id unique nullable, gateway_signature nullable, payload JSON, paid_at nullable, timestamps

**transactions**  
id, payment_id, type (charge, refund), amount, status, gateway_ref, payload JSON, timestamps

**payment_webhook_events** *(Phase 7)*  
id, provider, event_id nullable, event_type, payload_hash, status (received/processed/ignored/failed), payload JSON, error_message, processed_at, unique(provider, event_id), unique(provider, payload_hash)

**shipments**  
id, order_id, courier_id, tracking_number, status, shipped_at, delivered_at, label_path nullable

**couriers**  
id, name, tracking_url_template, is_active

**shipping_methods**  
id, name, code, is_active, sort_order

**shipping_rates**  
id, shipping_method_id, country_id, min_weight, max_weight, min_order, max_order, price, free_over_amount nullable, estimate_min_days, estimate_max_days

**postal_code_rules**  
id, country_id, pattern or range, is_serviceable, extra_days, extra_fee

**cancellations, returns, refunds**  
Request records linked to order/items with status workflow and stock effects.

---

## CMS, SEO, marketing

**settings** – key, value JSON, group (general, smtp, seo, inventory, payment)

**banners**  
id, title, desktop_image, mobile_image, url, country_id nullable, starts_at, ends_at, is_active, sort_order

**homepage_sections**  
id, type (hero, categories, featured_products, bestsellers, new_arrivals, trending, gifts, festival, testimonials, blog, html, newsletter), title, subtitle, config JSON (ids, limits), is_active, sort_order, country_id nullable

**menus, menu_items**  
Mega menu tree, admin-managed

**pages** – static CMS (about, policies) with SEO

**blogs, blog_categories**

**festival_pages** – landing pages with products/banners/SEO

**redirects** – from_path, to_path, status (301/302)

**announcements** – bar text, link, is_active, country_id nullable

**popups** – promo popups with schedule and country

**newsletter_subscribers** – email, consented_at, unsubscribed_at

---

## Communication and ops

**email_templates** – key, subject, body, is_active

**notifications** – Laravel database notifications

**activity_logs** – admin_id, action, subject_type, subject_id, properties JSON, ip, created_at

**jobs, job_batches, failed_jobs** – Laravel queue

**recently_viewed** – user_id/session_id, product_id, viewed_at

**Phase 4 interim:** recently viewed is session-based (`storefront.recently_viewed_product_ids`). Optional DB table can wait until account sync or analytics needs it.

**gift_cards, wallets, loyalty_accounts, referrals** – schema stubs in Phase 14; tables created when that phase starts so unused tables do not clutter v1.

---

## Indexing (minimum)

- Unique slugs, SKUs, order_number, coupon codes, iso2, currency codes
- orders: status, payment_status, country_id, created_at, user_id
- product_country_prices: (variant_id, country_id)
- stock_ledger: variant_id, created_at
- FULLTEXT on products.name, products.description (MySQL)

## Integrity rules

- Foreign keys on all relations
- Order snapshots never updated when product prices change
- Stock changes only through ledger service + transaction
- Deleting a country that has orders: deactivate, do not hard delete
