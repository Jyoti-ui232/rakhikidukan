@extends('layouts.storefront')

@section('title', $heading.' — '.config('app.name'))

@section('meta')
    @if (! empty($isSearch) || filled($filters['q'] ?? null) || request()->filled('sort') || request()->filled('category') || request()->filled('min_price') || request()->filled('max_price') || request()->boolean('gift_wrap'))
        <meta name="robots" content="noindex,follow">
    @endif
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ ! empty($isSearch) ? 'Search' : 'Catalogue' }}</p>
                <h1 class="h2 fw-bold mb-1">{{ $heading }}</h1>
                @if (! empty($categoryDescription))
                    <p class="mb-0 text-secondary">{{ $categoryDescription }}</p>
                @elseif (filled($filters['q'] ?? null))
                    <p class="mb-0 text-secondary">Showing matches for <strong>{{ $filters['q'] }}</strong>.</p>
                @else
                    <p class="mb-0 text-secondary">Filter by category, price, gift wrap, and sort by relevance, price, newest, or popularity.</p>
                @endif
            </div>
            <p class="mb-0 text-secondary">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('gift', $products->total()) }}</p>
        </div>

        @if (session('wishlist_status'))
            <div class="alert alert-success" role="status">{{ session('wishlist_status') }}</div>
        @endif

        <div class="row g-4">
            <aside class="col-lg-3">
                <form method="GET" action="{{ ! empty($isSearch) ? route('search') : ($activeCategory ? route('categories.show', $activeCategory) : route('catalogue.index')) }}" class="rkd-surface p-3 p-md-4">
                    <h2 class="h6 fw-bold mb-3">Filters</h2>

                    @if (! empty($isSearch) || filled($filters['q'] ?? null))
                        <div class="mb-3">
                            <label class="form-label" for="catalogue-q">Search</label>
                            <input id="catalogue-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" maxlength="100">
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label" for="catalogue-category">Category</label>
                        @if ($activeCategory && empty($isSearch))
                            <select id="catalogue-category" class="form-select" onchange="window.location=this.value">
                                <option value="{{ route('catalogue.index', array_filter(['q' => $filters['q'] ?? null, 'sort' => $sort, 'min_price' => $filters['min_price'] ?? null, 'max_price' => $filters['max_price'] ?? null, 'gift_wrap' => $filters['gift_wrap'] ?? null])) }}">All gifts</option>
                                @foreach ($categories as $category)
                                    <option value="{{ route('categories.show', [$category, 'q' => $filters['q'] ?? null, 'sort' => $sort, 'min_price' => $filters['min_price'] ?? null, 'max_price' => $filters['max_price'] ?? null, 'gift_wrap' => $filters['gift_wrap'] ?? null]) }}" @selected($activeCategory->id === $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <select id="catalogue-category" name="category" class="form-select">
                                <option value="">All gifts</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? null) === $category->slug)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="catalogue-min-price">Min price (INR)</label>
                        <input id="catalogue-min-price" type="number" name="min_price" min="0" step="1" value="{{ $filters['min_price'] ?? '' }}" class="form-control" inputmode="decimal">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="catalogue-max-price">Max price (INR)</label>
                        <input id="catalogue-max-price" type="number" name="max_price" min="0" step="1" value="{{ $filters['max_price'] ?? '' }}" class="form-control" inputmode="decimal">
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="catalogue-gift-wrap" name="gift_wrap" @checked(! empty($filters['gift_wrap']))>
                        <label class="form-check-label" for="catalogue-gift-wrap">Gift wrap available</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="catalogue-sort">Sort</label>
                        <select id="catalogue-sort" name="sort" class="form-select">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-rkd-maroon w-100 mb-2">Apply</button>
                    <a href="{{ ! empty($isSearch) ? route('search') : ($activeCategory ? route('categories.show', $activeCategory) : route('catalogue.index')) }}" class="btn btn-outline-secondary w-100">Clear</a>
                </form>
            </aside>

            <div class="col-lg-9">
                <x-storefront.product-grid :products="$products" :pricing="$pricing" :is-search="! empty($isSearch)" />
                <div class="mt-4">
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
