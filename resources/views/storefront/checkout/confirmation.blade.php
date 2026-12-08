@extends('layouts.storefront')

@section('title', 'Order '.$order->order_number.' — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-4 py-md-5">
        <div class="rkd-surface p-4 p-md-5 col-lg-8">
            <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ config('app.name') }}</p>
            <h1 class="h2 fw-bold mb-2">Thank you</h1>
            <p class="mb-4">Order <strong>{{ $order->order_number }}</strong> is placed for {{ $order->country_name }}.</p>

            @if (session('cart_status'))
                <div class="alert alert-success" role="status">{{ session('cart_status') }}</div>
            @endif

            <dl class="row small mb-4">
                <dt class="col-sm-4">Status</dt>
                <dd class="col-sm-8">{{ $order->status }} / {{ $order->payment_status }}</dd>
                <dt class="col-sm-4">Payment</dt>
                <dd class="col-sm-8">{{ $order->payment_method }}</dd>
                <dt class="col-sm-4">Currency</dt>
                <dd class="col-sm-8">{{ $order->currency_code }}</dd>
                <dt class="col-sm-4">Subtotal</dt>
                <dd class="col-sm-8">{{ $order->currency_symbol }}{{ number_format((float) $order->subtotal, 2) }}</dd>
                <dt class="col-sm-4">{{ $order->shipping_method_label ?: 'Shipping' }}</dt>
                <dd class="col-sm-8">{{ $order->currency_symbol }}{{ number_format((float) $order->shipping, 2) }} <span class="text-secondary">({{ $order->shipping_source }})</span></dd>
                <dt class="col-sm-4">{{ $order->tax_label ?: 'Tax' }}</dt>
                <dd class="col-sm-8">{{ $order->currency_symbol }}{{ number_format((float) $order->tax, 2) }} <span class="text-secondary">({{ $order->tax_source }})</span></dd>
                <dt class="col-sm-4">Total</dt>
                <dd class="col-sm-8 fw-bold">{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}</dd>
            </dl>

            <h2 class="h5 fw-bold mb-3">Items</h2>
            <ul class="list-unstyled mb-4">
                @foreach ($order->items as $item)
                    <li class="mb-2">
                        {{ $item->name }} × {{ $item->qty }} —
                        {{ $order->currency_symbol }}{{ number_format((float) $item->total, 2) }}
                        @if ($item->gift_wrap)
                            <span class="text-secondary">(gift wrap)</span>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($order->awaitsOnlinePayment())
                <div class="alert alert-warning" role="status">
                    This order is still awaiting online payment.
                    <a href="{{ route('checkout.pay', $order) }}" class="alert-link">Complete payment</a>
                </div>
            @endif

            <p class="small text-secondary mb-4">
                Country, currency, and unit prices are snapshotted on this order and will not change if catalogue prices update later.
            </p>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('catalogue.index') }}" class="btn btn-rkd-maroon">Continue shopping</a>
                @auth
                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline-secondary">Track order</a>
                    <a href="{{ route('account.dashboard') }}" class="btn btn-outline-secondary">Account</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
