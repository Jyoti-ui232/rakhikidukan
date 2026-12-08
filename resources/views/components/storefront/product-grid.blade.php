@props(['products', 'pricing', 'isSearch' => false])

@if ($products->isEmpty())
    <div class="rkd-surface p-4">
        @if ($isSearch)
            <p class="mb-0">No gifts match these filters yet. Try another category, clear price limits, or search again.</p>
        @else
            <p class="mb-0">No gifts match these filters yet. Try another category or clear search.</p>
        @endif
    </div>
@else
    <div class="row g-3 g-md-4">
        @foreach ($products as $product)
            <div class="col-6 col-md-4 col-xl-3">
                <x-storefront.product-card :product="$product" :pricing="$pricing" />
            </div>
        @endforeach
    </div>
@endif
