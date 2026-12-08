@extends('layouts.storefront')

@section('title', 'Cart — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ config('app.name') }}</p>
                <h1 class="h2 fw-bold mb-1">Cart</h1>
                <p class="mb-0 text-secondary">Prices for {{ $summary['country']['name'] }} in {{ $summary['currency_code'] }}.</p>
            </div>
            <p class="mb-0 text-secondary">{{ $summary['qty_count'] }} {{ \Illuminate\Support\Str::plural('item', $summary['qty_count']) }}</p>
        </div>

        @if (session('cart_status'))
            <div class="alert alert-success" role="status">{{ session('cart_status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! empty($summary['issues']))
            <div class="alert alert-warning" role="status">
                <ul class="mb-0">
                    @foreach ($summary['issues'] as $issue)
                        <li>{{ $issue }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($summary['lines_count'] < 1)
            <div class="rkd-surface p-4 p-md-5">
                <h2 class="h5 fw-bold mb-2">Your cart is empty</h2>
                <p class="mb-4 text-secondary">Browse the catalogue and add a gift when a destination price is published.</p>
                <a href="{{ route('catalogue.index') }}" class="btn btn-rkd-maroon">Browse gifts</a>
            </div>
        @else
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="d-grid gap-3">
                        @foreach ($summary['items'] as $line)
                            @php
                                $item = $line['item'];
                                $product = $line['product'];
                            @endphp
                            <article class="rkd-surface p-3 p-md-4">
                                <div class="row g-3 align-items-start">
                                    <div class="col-4 col-md-3">
                                        @if ($product->primaryImage)
                                            <img src="{{ asset($product->primaryImage->path) }}" alt="{{ $product->name }}" class="img-fluid rounded" width="160" height="120">
                                        @else
                                            <div class="rkd-product-card-fallback" style="min-height: 100px;" aria-hidden="true"></div>
                                        @endif
                                    </div>
                                    <div class="col-8 col-md-9">
                                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                            <div>
                                                <h2 class="h5 fw-bold mb-1">
                                                    <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                                </h2>
                                                @if ($product->sku)
                                                    <p class="small text-secondary mb-0">SKU {{ $product->sku }}</p>
                                                @endif
                                            </div>
                                            <p class="rkd-price mb-0">{{ $summary['currency_symbol'] }}{{ number_format((float) $line['line_total'], $summary['decimal_places']) }}</p>
                                        </div>
                                        <p class="small text-secondary mb-3">
                                            {{ $summary['currency_symbol'] }}{{ number_format((float) $line['unit_price'], $summary['decimal_places']) }} each
                                        </p>

                                        <form method="POST" action="{{ route('cart.items.update', $item) }}" class="row g-2 align-items-end">
                                            @csrf
                                            @method('PATCH')
                                            <div class="col-auto">
                                                <label class="form-label small mb-1" for="qty-{{ $item->id }}">Qty</label>
                                                <input id="qty-{{ $item->id }}" type="number" name="qty" min="0" max="99" value="{{ $line['qty'] }}" class="form-control form-control-sm" style="width: 5rem;">
                                            </div>
                                            @if ($product->gift_wrap_available)
                                                <div class="col-auto">
                                                    <div class="form-check mt-4">
                                                        <input class="form-check-input" type="checkbox" name="gift_wrap" value="1" id="wrap-{{ $item->id }}" @checked($line['gift_wrap'])>
                                                        <label class="form-check-label small" for="wrap-{{ $item->id }}">Gift wrap</label>
                                                    </div>
                                                </div>
                                            @endif
                                            <div class="col-12 col-md">
                                                <label class="form-label small mb-1" for="msg-{{ $item->id }}">Gift message</label>
                                                <input id="msg-{{ $item->id }}" type="text" name="gift_message" value="{{ old('gift_message', $line['gift_message']) }}" class="form-control form-control-sm" maxlength="500">
                                            </div>
                                            <div class="col-auto">
                                                <button type="submit" class="btn btn-sm btn-rkd-maroon">Update</button>
                                            </div>
                                        </form>

                                        <form method="POST" action="{{ route('cart.items.destroy', $item) }}" class="mt-2">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="rkd-surface p-3 p-md-4 sticky-lg-top">
                        <h2 class="h5 fw-bold mb-3">Order summary</h2>
                        <dl class="row small mb-3">
                            <dt class="col-6">Subtotal</dt>
                            <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['subtotal'], $summary['decimal_places']) }}</dd>
                            @if ((float) $summary['discount'] > 0)
                                <dt class="col-6">Discount{{ $summary['coupon_code'] ? ' ('.$summary['coupon_code'].')' : '' }}</dt>
                                <dd class="col-6 text-end">−{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['discount'], $summary['decimal_places']) }}</dd>
                            @endif
                            <dt class="col-6">{{ $summary['gift_wrap_label'] }}</dt>
                            <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['gift_wrap_total'], $summary['decimal_places']) }}</dd>
                            <dt class="col-6">{{ $summary['shipping_label'] }}</dt>
                            <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['shipping'], $summary['decimal_places']) }}</dd>
                            <dt class="col-6">{{ $summary['tax_label'] }}</dt>
                            <dd class="col-6 text-end">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['tax'], $summary['decimal_places']) }}</dd>
                            <dt class="col-6 fw-bold">Total</dt>
                            <dd class="col-6 text-end fw-bold">{{ $summary['currency_symbol'] }}{{ number_format((float) $summary['grand_total'], $summary['decimal_places']) }}</dd>
                        </dl>

                        <p class="small text-secondary mb-3">
                            Shipping and tax use admin rates when configured. Otherwise an explicit 0.00 placeholder is shown — nothing is invented.
                        </p>

                        <form method="POST" action="{{ route('cart.coupon.apply') }}" class="mb-3">
                            @csrf
                            <label class="form-label small" for="coupon-code">Coupon</label>
                            <div class="input-group input-group-sm">
                                <input id="coupon-code" type="text" name="code" class="form-control" placeholder="Code" value="{{ old('code', $summary['coupon_code']) }}">
                                <button class="btn btn-outline-secondary" type="submit">Apply</button>
                            </div>
                        </form>
                        @if ($summary['coupon_code'])
                            <form method="POST" action="{{ route('cart.coupon.destroy') }}" class="mb-3">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link px-0">Remove coupon</button>
                            </form>
                        @endif

                        <a href="{{ route('checkout') }}" class="btn btn-rkd-orange w-100">Proceed to checkout</a>
                        <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary w-100 mt-2">Continue shopping</a>
                    </aside>
                </div>
            </div>
        @endif
    </div>
@endsection
