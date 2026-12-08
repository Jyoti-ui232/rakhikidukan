<header class="rkd-header">
    <div class="rkd-header-main">
        <div class="container py-2 py-lg-3">
            <div class="rkd-header-row">
                <button
                    class="rkd-menu-button d-md-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#storeNav"
                    aria-controls="storeNav"
                >
                    <span class="visually-hidden">Open menu</span>
                    <svg width="22" height="16" viewBox="0 0 22 16" aria-hidden="true" focusable="false">
                        <path d="M1 1.5h20M1 8h20M1 14.5h20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>

                <a href="{{ route('home') }}" class="rkd-logo-link">
                    <img src="{{ asset('images/branding/logo.jpg') }}" alt="{{ config('app.name') }}" class="rkd-logo">
                </a>

                <div class="d-none d-lg-block rkd-header-search">
                    <x-storefront.search-form id="store-search" />
                </div>

                <div class="d-none d-lg-block rkd-header-context">
                    <x-storefront.context-selector id-prefix="desktop" />
                </div>

                <div class="rkd-header-tools">
                    <x-storefront.account-links variant="tool" />
                    <a class="rkd-tool" href="{{ route('wishlist') }}">
                        <span class="visually-hidden">Wishlist{{ ($storefront['wishlist_count'] ?? 0) > 0 ? ', '.$storefront['wishlist_count'].' saved' : '' }}</span>
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                        <span class="rkd-tool-label" aria-hidden="true">Wishlist</span>
                        @if (($storefront['wishlist_count'] ?? 0) > 0)
                            <span class="rkd-count-badge" aria-hidden="true">{{ $storefront['wishlist_count'] }}</span>
                        @endif
                    </a>
                    <a class="rkd-tool" href="{{ route('home') }}#recently-viewed">
                        <span class="visually-hidden">Recently viewed</span>
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M12 8v5l3 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                        <span class="rkd-tool-label" aria-hidden="true">Viewed</span>
                    </a>
                    <a class="rkd-tool" href="{{ route('cart') }}">
                        <span class="visually-hidden">Cart{{ ($storefront['cart_count'] ?? 0) > 0 ? ', '.$storefront['cart_count'].' items' : '' }}</span>
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M6 7h15l-1.5 9h-12z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M6 7 5 4H2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="9" cy="20" r="1.3" fill="currentColor"/>
                            <circle cx="18" cy="20" r="1.3" fill="currentColor"/>
                        </svg>
                        <span class="rkd-tool-label" aria-hidden="true">Cart</span>
                        @if (($storefront['cart_count'] ?? 0) > 0)
                            <span class="rkd-count-badge" aria-hidden="true">{{ $storefront['cart_count'] }}</span>
                        @endif
                    </a>
                </div>
            </div>

            <div class="d-lg-none d-grid gap-2 mt-2">
                <x-storefront.search-form id="store-search-bar" />
                <x-storefront.context-selector id-prefix="header-mobile" />
            </div>
        </div>
    </div>

    <div class="rkd-nav-bar d-none d-md-block">
        <div class="container">
            <x-storefront.category-nav variant="desktop" />
        </div>
    </div>

    <div class="offcanvas offcanvas-start rkd-offcanvas" tabindex="-1" id="storeNav" aria-labelledby="storeNavLabel">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5 mb-0" id="storeNavLabel">Menu</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-4">
            <x-storefront.account-links />
            <x-storefront.category-nav variant="mobile" />
        </div>
    </div>
</header>
