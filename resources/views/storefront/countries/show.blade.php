@extends('layouts.storefront')

@section('title', 'Send rakhi to '.$country->name.' | '.config('app.name'))

@section('meta')
    <meta name="description" content="Send rakhi and festival gifts to {{ $country->name }} from {{ config('app.name') }}.">
@endsection

@section('content')
    <section class="rkd-section rkd-country-landing">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Send rakhi to {{ $country->name }}</li>
                </ol>
            </nav>

            <header class="mb-4">
                <p class="rkd-eyebrow mb-2">Destination shopping</p>
                <h1 class="display-6 fw-bold mb-2">Send rakhi to {{ $country->name }}</h1>
                <p class="lead text-secondary mb-0">
                    Browse gifts available for {{ $country->name }}
                    @if ($country->defaultCurrency)
                        in {{ $country->defaultCurrency->code }}
                    @endif
                    @if ($country->delivery_estimate_min_days && $country->delivery_estimate_max_days)
                        · typical delivery {{ $country->delivery_estimate_min_days }}–{{ $country->delivery_estimate_max_days }} days
                    @endif
                    .
                </p>
            </header>

            @if ($products->isEmpty())
                <p class="text-secondary">Gifts for {{ $country->name }} are not listed yet. Try another destination from the header.</p>
            @else
                <x-storefront.product-grid :products="$products" :pricing="$pricing" />
                <div class="mt-4">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
