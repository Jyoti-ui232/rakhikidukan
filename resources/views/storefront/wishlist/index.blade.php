@extends('layouts.storefront')

@section('title', 'Wishlist — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">Saved gifts</p>
                <h1 class="h2 fw-bold mb-1">Wishlist</h1>
                <p class="mb-0 text-secondary">Saved on this device for now. Account sync comes with later customer account work.</p>
            </div>
            <p class="mb-0 text-secondary">{{ $count }} {{ \Illuminate\Support\Str::plural('gift', $count) }}</p>
        </div>

        @if (session('wishlist_status'))
            <div class="alert alert-success" role="status">{{ session('wishlist_status') }}</div>
        @endif

        @if ($products->isEmpty())
            <div class="rkd-surface p-4 p-md-5">
                <h2 class="h5 fw-bold mb-2">No saved gifts yet</h2>
                <p class="mb-4 text-secondary">Browse the catalogue and use Save to wishlist on a product page.</p>
                <a href="{{ route('catalogue.index') }}" class="btn btn-rkd-maroon">Browse gifts</a>
            </div>
        @else
            <div class="row g-3 g-md-4">
                @foreach ($products as $product)
                    <div class="col-6 col-md-4 col-xl-3">
                        <div class="rkd-wishlist-item h-100">
                            <x-storefront.product-card :product="$product" :pricing="$pricing" />
                            <form method="POST" action="{{ route('wishlist.destroy', $product) }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-secondary w-100">Remove</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
