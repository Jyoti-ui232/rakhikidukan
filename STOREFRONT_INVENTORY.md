# Storefront Page Inventory – Rakhi Ki Dukan

Original Blade implementation inspired by rakhi.com information architecture. Content and images will be admin-managed / owner-supplied. Brand name everywhere: **Rakhi Ki Dukan**.

**Current code:** `HomeController` and customer auth controllers exist; views `storefront.home`, `storefront.auth.*`, etc. are **not created yet** (only default `welcome.blade.php` remains).

## Global chrome

- Announcement bar (admin)
- Header: logo (supplied), country selector, currency selector, search with suggestions, login/account, wishlist, cart count
- Mega menu: categories, rakhi types, combos, relations, gifts, country destinations, festivals
- Mobile off-canvas nav
- Footer: category groups, country links, policies, contact, social, newsletter
- Promo popup (optional, admin)
- Country/currency persistence across pages

## Pages

| Route name (planned) | Page | Notes |
|---|---|---|
| home | Homepage | Dynamic sections |
| categories.show | Category / listing | Filters, sort, pagination |
| products.show | Product detail | Gallery zoom, variants, country price, gift message, wrap, reviews, related |
| search | Search results | Empty state |
| cart | Cart | Qty, coupon, summary |
| checkout | Checkout | Customer + recipient, addresses, shipping, payment |
| checkout.success | Order confirmation | |
| login / register / password | Auth | Email verification (controllers present) |
| account.* | Account dashboard, profile, addresses, orders, tracking, cancel/return, wishlist, reviews |
| country.landing | Send rakhi to {country} | SEO landing |
| festivals.show | Festival collection | |
| blog.index / show | Blog | |
| pages.show | CMS (about, FAQ, shipping, timeline, contact, policies) |
| wishlist | Wishlist | |
| 404 | Not found | |

## Homepage section types (admin)

hero_banner, featured_categories, featured_products, bestsellers, new_arrivals, trending, popular_gifts, festival_collection, occasion_collection, country_promo, testimonials, blog, newsletter, custom_html, recently_viewed (session-based, not always CMS)

## Listing filters (v1)

Category, price range (country currency), availability, sort (newest, price, popular), pagination.

## Checkout fields (v1)

Buyer details, recipient details, shipping address, billing same-or-different, country, postal code, delivery date if method supports it, gift message, gift wrap, shipping method, coupon, payment method, order summary.
