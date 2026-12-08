@extends('layouts.storefront')

@section('title', config('app.name'))

@section('content')
    @php
        $banners = $sections['banners'];
        $featuredCategories = $sections['featured_categories'];
        $bestsellers = $sections['bestsellers'];
        $trending = $sections['trending'];
        $newArrivals = $sections['new_arrivals'];
        $festivalCategories = $sections['festival_categories'];
        $occasionCategories = $sections['occasion_categories'];
        $promos = $sections['promos'];
    @endphp

    <section class="rkd-hero" aria-label="Featured banners">
        @if ($banners->isNotEmpty())
            <div class="swiper rkd-hero-swiper" data-rkd-hero-swiper>
                <div class="swiper-wrapper">
                    @foreach ($banners as $index => $banner)
                        <div class="swiper-slide">
                            <div class="rkd-hero-slide">
                                <a class="rkd-hero-media" href="{{ $banner->url ?: route('catalogue.index') }}">
                                    @php
                                        $mobilePath = $banner->mobile_image ? public_path(ltrim($banner->mobile_image, '/')) : null;
                                        $mobileDimensions = ($mobilePath && is_file($mobilePath)) ? @getimagesize($mobilePath) : null;
                                        $hasMobileArt = is_array($mobileDimensions)
                                            && (int) $mobileDimensions[0] === 750
                                            && (int) $mobileDimensions[1] === 900
                                            && $banner->mobile_image !== $banner->desktop_image;
                                    @endphp
                                    <picture>
                                        @if ($hasMobileArt)
                                            <source media="(max-width: 767.98px)" srcset="{{ asset($banner->mobile_image) }}">
                                        @endif
                                        @if ($index === 0)
                                            <img
                                                src="{{ asset($banner->desktop_image ?: $banner->mobile_image) }}"
                                                alt=""
                                                class="rkd-hero-image"
                                                width="1920"
                                                height="650"
                                                fetchpriority="high"
                                                decoding="async"
                                            >
                                        @else
                                            <img
                                                src="{{ asset($banner->desktop_image ?: $banner->mobile_image) }}"
                                                alt=""
                                                class="rkd-hero-image"
                                                width="1920"
                                                height="650"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        @endif
                                    </picture>
                                    <span class="visually-hidden">{{ $banner->button_text ?: 'Shop gifts' }}: {{ $banner->title }}</span>
                                </a>
                                <div class="rkd-hero-copy visually-hidden">
                                    <p class="rkd-hero-brand">{{ config('app.name') }}</p>
                                    <h1>{{ $banner->title }}</h1>
                                    @if ($banner->subtitle)
                                        <p>{{ $banner->subtitle }}</p>
                                    @endif
                                    <a href="{{ $banner->url ?: route('catalogue.index') }}">{{ $banner->button_text ?: 'Shop gifts' }}</a>
                                    <a href="{{ route('categories.show', 'raksha-bandhan') }}">Festival picks</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if ($banners->count() > 1)
                    <div class="swiper-button-prev rkd-hero-nav d-none d-md-flex" aria-label="Previous slide"></div>
                    <div class="swiper-button-next rkd-hero-nav d-none d-md-flex" aria-label="Next slide"></div>
                    <div class="swiper-pagination rkd-hero-pagination"></div>
                @endif
            </div>
        @else
            <div class="rkd-hero-slide rkd-hero-fallback">
                <div class="container rkd-hero-copy">
                    <p class="rkd-hero-brand">{{ config('app.name') }}</p>
                    <h1 class="display-5 fw-bold mb-3">{{ $copy['hero_fallback_title'] ?? 'Send rakhi with care' }}</h1>
                    <p class="lead mb-4">{{ $copy['hero_fallback_text'] ?? '' }}</p>
                    <a href="{{ route('catalogue.index') }}" class="btn btn-rkd-orange btn-lg">Browse catalogue</a>
                </div>
            </div>
        @endif
    </section>

    @if ($featuredCategories->isNotEmpty())
        <section class="container py-5">
            <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <h2 class="h3 fw-bold mb-1">Featured categories</h2>
                    <p class="mb-0 text-secondary">Start with the collections shoppers ask for most.</p>
                </div>
                <a href="{{ route('catalogue.index') }}" class="fw-semibold">View all</a>
            </div>
            <div class="row g-3">
                @foreach ($featuredCategories as $category)
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ route('categories.show', $category) }}" class="rkd-category-tile text-decoration-none">
                            <span class="rkd-category-tile-label">{{ $category->name }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @foreach ([
        ['items' => $bestsellers, 'title' => $copy['bestsellers'] ?? 'Best sellers'],
        ['items' => $trending, 'title' => $copy['trending'] ?? 'Trending now'],
        ['items' => $newArrivals, 'title' => $copy['new_arrivals'] ?? 'New arrivals'],
        ['items' => $promos, 'title' => $copy['promos'] ?? 'Featured gifts'],
    ] as $block)
        @if ($block['items']->isNotEmpty())
            <section class="container pb-5">
                <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
                    <h2 class="h3 fw-bold mb-0">{{ $block['title'] }}</h2>
                    <a href="{{ route('catalogue.index') }}" class="fw-semibold">Shop all</a>
                </div>
                <x-storefront.product-grid :products="$block['items']" :pricing="$pricing" />
            </section>
        @endif
    @endforeach

    @if (($recentlyViewed ?? collect())->isNotEmpty())
        <section class="container pb-5" id="recently-viewed">
            <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
                <h2 class="h3 fw-bold mb-0">{{ $copy['recently_viewed'] ?? 'Recently viewed' }}</h2>
                <a href="{{ route('catalogue.index') }}" class="fw-semibold">Continue browsing</a>
            </div>
            <x-storefront.product-grid :products="$recentlyViewed" :pricing="$pricing" />
        </section>
    @endif

    @if ($festivalCategories->isNotEmpty() || $occasionCategories->isNotEmpty())
        <section class="rkd-band py-5">
            <div class="container">
                <div class="row g-4">
                    @if ($festivalCategories->isNotEmpty())
                        <div class="col-lg-6">
                            <h2 class="h3 fw-bold mb-3">{{ $copy['festivals'] ?? 'Festival collections' }}</h2>
                            <ul class="list-unstyled d-grid gap-2 mb-0">
                                @foreach ($festivalCategories as $category)
                                    <li>
                                        <a class="rkd-band-link" href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($occasionCategories->isNotEmpty())
                        <div class="col-lg-6">
                            <h2 class="h3 fw-bold mb-3">{{ $copy['occasions'] ?? 'Gifts by relation' }}</h2>
                            <ul class="list-unstyled d-grid gap-2 mb-0">
                                @foreach ($occasionCategories as $category)
                                    <li>
                                        <a class="rkd-band-link" href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <section class="container py-5">
        <div class="rkd-promo-strip rkd-surface p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h2 class="h3 fw-bold mb-2">Prices follow your destination</h2>
                    <p class="mb-0">Shopping for {{ $storefront['country']['name'] }} with amounts in {{ $storefront['currency']['code'] }}. Cart and checkout open in a later phase.</p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <a href="{{ route('catalogue.index') }}" class="btn btn-rkd-maroon">Browse the catalogue</a>
                </div>
            </div>
        </div>
    </section>

    <section class="container pb-5">
        <div class="rkd-surface p-4 p-md-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <h2 class="h3 fw-bold mb-2">{{ $copy['newsletter'] ?? 'Festival reminders' }}</h2>
                    <p class="mb-0">{{ $copy['newsletter_help'] ?? '' }}</p>
                </div>
                <div class="col-lg-6">
                    <x-storefront.newsletter-form />
                </div>
            </div>
        </div>
    </section>
@endsection
