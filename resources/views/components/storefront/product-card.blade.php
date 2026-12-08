@props(['product', 'pricing'])

@php
    $priceModel = $product->resolved_price ?? null;
    $price = $pricing->format($priceModel);
    $image = $product->primaryImage?->path ?? $product->images->first()?->path;
@endphp

<article class="rkd-product-card h-100">
    <a href="{{ route('products.show', $product) }}" class="rkd-product-card-link text-decoration-none text-reset d-flex flex-column h-100">
        <div class="rkd-product-card-media">
            @if ($image)
                <img src="{{ asset($image) }}" alt="{{ $product->primaryImage?->alt ?? $product->name }}" loading="lazy" width="400" height="300">
            @else
                <div class="rkd-product-card-fallback" aria-hidden="true"></div>
            @endif
            @if ($product->is_new)
                <span class="rkd-product-flag">New</span>
            @elseif ($price && $price['on_sale'])
                <span class="rkd-product-flag">Sale</span>
            @endif
        </div>
        <div class="rkd-product-card-body d-flex flex-column flex-grow-1">
            <h3 class="h6 fw-bold mb-2">{{ $product->name }}</h3>
            @if ($product->short_description)
                <p class="small text-secondary mb-3">{{ \Illuminate\Support\Str::limit($product->short_description, 90) }}</p>
            @endif
            <div class="mt-auto">
                @if ($price)
                    <p class="mb-0 fw-semibold">
                        <span class="rkd-price">{{ $price['display'] }}</span>
                        @if ($price['on_sale'])
                            <span class="rkd-price-was">{{ $price['regular_display'] }}</span>
                        @endif
                    </p>
                @else
                    <p class="mb-0 small text-secondary">Price for {{ $storefront['country']['name'] }} coming soon</p>
                @endif
            </div>
        </div>
    </a>
</article>
