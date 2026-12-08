# Storefront Page Inventory – Rakhi Ki Dukan

Original Blade implementation inspired by rakhi.com information architecture. Content and images will be admin-managed / owner-supplied. Brand name everywhere: **Rakhi Ki Dukan**.

**Current code:** Announcement, header, mega menu, mobile offcanvas, and footer are live. Country/currency selector is DB-backed. Mega menu and footer link to catalogue, categories, and country landings. Homepage sections, product listing, search, wishlist, recently viewed, country landings, product detail (add to cart), cart, checkout, account (profile/addresses/orders), and Razorpay pay/verify are live with demo seed data. Live Razorpay keys still needed for real charges.

## Global chrome

- Announcement bar (config; Phase 9 CMS later)
- Header: logo (supplied), country selector, currency selector, search with suggestions, login/account, wishlist (count badge), cart
- Mega menu: category groups with live category links + All gifts
- Mobile off-canvas nav
- Footer: shop links, account, help, newsletter form, social when configured
- Country/currency persistence across pages (session)
- Wishlist and recently viewed persistence (session until account sync)

## Pages

| Route name | Page | Status |
|---|---|---|
| home | Homepage | Live – banners, categories, product rails, recently viewed, festivals, newsletter |
| catalogue.index | All gifts listing | Live – filter, sort, pagination, price/gift-wrap refinements |
| categories.show | Category listing | Live |
| products.show | Product detail | Live – gallery, price, related, wishlist toggle, recently viewed |
| search | Search results | Live – suggestions, filters, relevance sort, no-results page |
| search.suggestions | Search suggestions JSON | Live |
| cart | Cart | Live – add/update/remove, coupon stub, country prices |
| cart.store / items.* / coupon.* | Cart mutations | Live |
| wishlist | Wishlist | Live – session add/remove/list |
| wishlist.store / toggle / destroy | Wishlist mutations | Live |
| newsletter.store | Newsletter subscribe | Live UI + DB row |
| checkout / checkout.store / checkout.confirmation | Checkout | Live – guest or account; COD India or Razorpay online |
| checkout.pay / checkout.pay.verify | Online payment | Live – Razorpay Checkout.js + server signature verify |
| webhooks.razorpay | Razorpay webhooks | Live – signature + duplicate protection |
| login / register / password | Auth | Live |
| account.dashboard / profile.* / addresses.* / orders.* | Account | Live – profile, addresses, order history + tracking |
| countries.landing | Send rakhi to {country} | Live – `/send-rakhi-to-{slug}` sets context + lists available gifts |
| festivals.show | Festival collection | Uses category pages for now |
| blog.index / show | Blog | Not built |
| pages.show | CMS pages | Not built |

## Homepage section types

hero banners, featured_categories, bestsellers, trending, new_arrivals, recently_viewed, festival_collection, occasion_collection, featured promos, newsletter. Admin-managed homepage sections remain Phase 9.

## Listing filters (v1)

Category, sort (newest, price asc/desc, popular, relevance when searching), search query, min/max price, gift wrap available, pagination.

## Checkout fields (v1)

Buyer details, recipient details, shipping address, billing same-or-different, country, postal code, delivery date if method supports it, gift message, gift wrap, shipping method, coupon, payment method, order summary.
