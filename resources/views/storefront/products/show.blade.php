@extends('layouts.storefront')

@section('title', ($product->meta_title ?: $product->name).' — '.config('app.name'))

@section('meta')
    @if ($product->meta_description)
        <meta name="description" content="{{ $product->meta_description }}">
    @endif
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <nav aria-label="Breadcrumb" class="mb-4">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('catalogue.index') }}">Catalogue</a></li>
                @if ($product->categories->isNotEmpty())
                    <li class="breadcrumb-item">
                        <a href="{{ route('categories.show', $product->categories->first()) }}">{{ $product->categories->first()->name }}</a>
                    </li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
            </ol>
        </nav>

        @if (session('wishlist_status'))
            <div class="alert alert-success" role="status">{{ session('wishlist_status') }}</div>
        @endif

        <div class="row g-4 g-xl-5">
            <div class="col-lg-6">
                @php $gallery = $product->images; @endphp
                <div class="rkd-gallery" x-data="{ active: 0 }">
                    <div class="rkd-gallery-main rkd-surface overflow-hidden mb-3">
                        @forelse ($gallery as $index => $image)
                            <img
                                src="{{ asset($image->path) }}"
                                alt="{{ $image->alt ?: $product->name }}"
                                class="rkd-gallery-image"
                                x-show="active === {{ $index }}"
                                x-cloak
                                width="800"
                                height="600"
                            >
                        @empty
                            <div class="rkd-product-card-fallback" style="min-height: 320px;" aria-hidden="true"></div>
                        @endforelse
                    </div>
                    @if ($gallery->count() > 1)
                        <div class="d-flex flex-wrap gap-2" role="list">
                            @foreach ($gallery as $index => $image)
                                <button
                                    type="button"
                                    class="rkd-gallery-thumb"
                                    role="listitem"
                                    @click="active = {{ $index }}"
                                    :aria-pressed="active === {{ $index }}"
                                >
                                    <img src="{{ asset($image->path) }}" alt="" width="88" height="66">
                                    <span class="visually-hidden">Show image {{ $index + 1 }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-6">
                <p class="text-uppercase small fw-semibold mb-2" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ config('app.name') }}</p>
                <h1 class="h2 fw-bold mb-3">{{ $product->name }}</h1>

                @if (! ($product->available_in_country ?? true))
                    <p class="mb-3 text-secondary">This gift is not available for {{ $storefront['country']['name'] }} right now. Choose another destination in the header.</p>
                @elseif ($price)
                    <p class="rkd-pdp-price mb-3">
                        <span class="rkd-price">{{ $price['display'] }}</span>
                        @if ($price['on_sale'])
                            <span class="rkd-price-was">{{ $price['regular_display'] }}</span>
                        @endif
                        <span class="d-block small text-secondary mt-1">
                            Shown for {{ $storefront['country']['name'] }} in {{ $price['currency_code'] }}
                            @if (! empty($price['converted']))
                                (converted from {{ $price['source_currency_code'] }} for display)
                            @endif
                        </span>
                    </p>
                @else
                    <p class="mb-3 text-secondary">A price for {{ $storefront['country']['name'] }} is not published yet.</p>
                @endif

                @if ($product->short_description)
                    <p class="lead mb-4">{{ $product->short_description }}</p>
                @endif

                @if ($product->description)
                    <div class="mb-4">
                        <h2 class="h5 fw-bold">About this gift</h2>
                        <p class="mb-0">{{ $product->description }}</p>
                    </div>
                @endif

                <dl class="row small mb-4">
                    @if ($product->sku)
                        <dt class="col-sm-4">SKU</dt>
                        <dd class="col-sm-8">{{ $product->sku }}</dd>
                    @endif
                    <dt class="col-sm-4">Gift wrap</dt>
                    <dd class="col-sm-8">{{ $product->gift_wrap_available ? 'Available in cart' : 'Not offered' }}</dd>
                    @if ($product->categories->isNotEmpty())
                        <dt class="col-sm-4">Categories</dt>
                        <dd class="col-sm-8 mb-0">
                            @foreach ($product->categories as $category)
                                <a href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>@if (! $loop->last), @endif
                            @endforeach
                        </dd>
                    @endif
                </dl>

                <div class="rkd-surface p-3 p-md-4">
                    @if (session('cart_status'))
                        <div class="alert alert-success" role="status">{{ session('cart_status') }}</div>
                    @endif

                    @if (($product->available_in_country ?? true) && $price)
                        <form method="POST" action="{{ route('cart.store', $product) }}" class="mb-3">
                            @csrf
                            <div class="row g-2 align-items-end mb-3">
                                <div class="col-auto">
                                    <label class="form-label small mb-1" for="pdp-qty">Qty</label>
                                    <input id="pdp-qty" type="number" name="qty" min="1" max="99" value="1" class="form-control" style="width: 5rem;">
                                </div>
                                @if ($product->gift_wrap_available)
                                    <div class="col-auto">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" name="gift_wrap" value="1" id="pdp-wrap">
                                            <label class="form-check-label" for="pdp-wrap">Gift wrap</label>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label small" for="pdp-message">Gift message (optional)</label>
                                <input id="pdp-message" type="text" name="gift_message" class="form-control" maxlength="500">
                            </div>
                            @if ($product->stock_qty !== null)
                                <p class="small text-secondary mb-3">{{ $product->stock_qty }} in stock</p>
                            @endif
                            <button type="submit" class="btn btn-rkd-orange">Add to cart</button>
                        </form>
                    @elseif (! ($product->available_in_country ?? true))
                        <p class="mb-3 text-secondary">This gift cannot be added for the selected destination.</p>
                    @else
                        <p class="mb-3 text-secondary">Add to cart needs a published price for {{ $storefront['country']['name'] }}.</p>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                            @csrf
                            <button type="submit" class="btn {{ $onWishlist ? 'btn-outline-secondary' : 'btn-rkd-maroon' }}">
                                {{ $onWishlist ? 'Remove from wishlist' : 'Save to wishlist' }}
                            </button>
                        </form>
                        <a href="{{ route('cart') }}" class="btn btn-outline-secondary">View cart</a>
                        <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary">Back to catalogue</a>
                    </div>
                </div>
            </div>
        </div>

        <section class="mt-5 pt-4" id="reviews">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <h2 class="h3 fw-bold mb-1">Customer reviews</h2>
                    <p class="mb-0 text-secondary">
                        @if (($reviews ?? collect())->isNotEmpty())
                            Average {{ number_format($avgRating, 1) }} / 5 from {{ $reviews->count() }} approved review{{ $reviews->count() === 1 ? '' : 's' }}.
                        @else
                            No approved reviews yet.
                        @endif
                    </p>
                </div>
            </div>

            @if (session('review_status'))
                <div class="alert alert-success" role="status">{{ session('review_status') }}</div>
            @endif
            @error('rating')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            @auth
                @if (! $userReview)
                    <div class="rkd-surface p-3 mb-4" style="max-width: 36rem;">
                        <form method="POST" action="{{ route('products.reviews.store', $product) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="rating">Rating</label>
                                <select id="rating" name="rating" class="form-select" required>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} star{{ $i === 1 ? '' : 's' }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="title">Title</label>
                                <input id="title" name="title" class="form-control" maxlength="160" value="{{ old('title') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="body">Review</label>
                                <textarea id="body" name="body" class="form-control" rows="3" maxlength="2000">{{ old('body') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-rkd-maroon btn-sm">Submit for moderation</button>
                        </form>
                    </div>
                @else
                    <p class="text-secondary small mb-4">Your review is {{ $userReview->status }}.</p>
                @endif
            @else
                <p class="text-secondary mb-4"><a href="{{ route('login') }}">Sign in</a> after purchasing to leave a review.</p>
            @endauth

            <div class="vstack gap-3">
                @forelse ($reviews ?? [] as $review)
                    <article class="border-bottom pb-3">
                        <div class="fw-semibold">{{ $review->rating }}/5 — {{ $review->title ?: 'Review' }}</div>
                        <div class="small text-secondary mb-1">{{ $review->user?->name }} · {{ $review->created_at?->timezone(config('app.timezone'))->format('d M Y') }}</div>
                        @if ($review->body)
                            <p class="mb-0">{{ $review->body }}</p>
                        @endif
                    </article>
                @empty
                    <p class="text-secondary mb-0">Be the first approved reviewer for this gift.</p>
                @endforelse
            </div>
        </section>

        @if ($related->isNotEmpty())
            <section class="mt-5 pt-4">
                <h2 class="h3 fw-bold mb-4">Related gifts</h2>
                <x-storefront.product-grid :products="$related" :pricing="$pricing" />
            </section>
        @endif

        @if (($recent ?? collect())->isNotEmpty())
            <section class="mt-5 pt-2">
                <h2 class="h3 fw-bold mb-4">Recently viewed</h2>
                <x-storefront.product-grid :products="$recent" :pricing="$pricing" />
            </section>
        @endif
    </div>
@endsection
