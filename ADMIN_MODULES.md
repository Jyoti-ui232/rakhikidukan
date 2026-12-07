# Admin Modules – Rakhi Ki Dukan

Admin URL prefix: `/admin`. Separate `admin` guard. Spatie roles (seeded in `RolePermissionSeeder`, not yet applied to DB):

- Super Admin
- Manager
- Order Manager
- Inventory Manager
- Product Manager
- Content Manager

Each module lists intended permissions: `view`, `create`, `update`, `delete`, plus extras where needed (`dispatch`, `refund`, `export`, `adjust`).

UI: sidebar, dashboard cards, searchable/filterable paginated tables, Bootstrap forms, confirmation dialogs, status badges, AJAX for inline status toggles only.

Look/feel inspiration: Devbhoomi Naturals admin UX only — **no code reuse**.

**Current code:** `Admin\Auth\LoginController`, `Admin\DashboardController`, routes in `routes/admin.php`. Blade views `admin.auth.login` and `admin.dashboard` are **not created yet**.

---

| # | Module | Capabilities |
|---|---|---|
| 1 | Dashboard | Sales, orders, revenue, pending/completed/cancelled, customers, low stock, inventory valuation, country sales, monthly chart, recent orders, bestsellers, activity – **live DB data** |
| 2 | Products | CRUD, images (order, primary), variants, SKU/barcode, descriptions, specs, cost, country prices, availability, stock display, featured, SEO |
| 3 | Categories | Nested categories, images, banners, sort, status, SEO |
| 4 | Inventory | Warehouse (single), stock in/out/adjust, ledger, low-stock, valuation; no negative stock unless setting allows |
| 5 | Suppliers & purchases | Supplier CRUD, PO, receive qty, costs, payments, history |
| 6 | Orders | List/detail, status, payment, invoice PDF, dispatch, courier, tracking, cancel, return, refund |
| 7 | Customers | List, profile, addresses, orders, enable/disable |
| 8 | Countries | CRUD, flags, currency, default, shipping/tax/payment flags, contact, estimates, banners, product availability |
| 9 | Currencies | CRUD, symbol, decimals, default, rates, status |
| 10 | Shipping & couriers | Methods, country rates, free-shipping rules, postal serviceability, estimates, tracking templates |
| 11 | Coupons | Percent/fixed, min/max, limits, country/product/category, dates |
| 12 | CMS | Logo/favicon (use owner **Rakhi Ki Dukan** files), contacts, header/footer, announcement, mega menu, banners, homepage sections (order, enable, bind products/categories), pages, social, popups |
| 13 | Blogs | Categories, posts, SEO, publish |
| 14 | Festival pages | Landing CMS |
| 15 | Payments | Razorpay keys (env/settings encrypted), COD per country, transactions, refunds |
| 16 | Reports | Sales, orders, products, country, payments, inventory, purchases, returns, refunds, profit (from recorded cost); date filters; CSV/Excel |
| 17 | Roles | Roles, permissions, assign admins |
| 18 | Settings | SMTP, sender, queue, stock rules, checkout, SEO defaults, analytics IDs |
| 19 | Email templates | Edit subjects/bodies, enable/disable each notification |
| 20 | Notifications | In-app admin alerts; email log list where practical |
| 21 | Activity log | Filter by admin/module |
| 22 | Redirects | 301/302 manager |
| 23 | Reviews | Moderate product reviews |

Storefront-only features (wishlist, recently viewed) are visible on customer profiles but not separate heavy modules.
