@extends('layouts.storefront')

@section('title', 'Order '.$order->order_number.' — '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container py-5">
        <p class="mb-1"><a href="{{ route('account.orders.index') }}" class="small">&larr; All orders</a></p>
        <h1 class="h3 fw-bold mb-3">Order {{ $order->order_number }}</h1>
        @include('storefront.account.partials.nav')

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Tracking</h2>
                    <ol class="list-unstyled mb-3">
                        @foreach ($trackingSteps as $step)
                            <li class="d-flex align-items-start gap-3 mb-3">
                                <span class="mt-1 rounded-circle d-inline-block"
                                      style="width: 0.75rem; height: 0.75rem; background: {{ $step['done'] || $step['current'] ? 'var(--rkd-maroon)' : '#ced4da' }};"></span>
                                <div>
                                    <div class="fw-semibold {{ $step['current'] ? '' : 'text-secondary' }}">{{ $step['label'] }}</div>
                                    @if ($step['current'])
                                        <div class="small text-secondary">Current status</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    @if ($order->tracking_number)
                        <p class="mb-1 small"><strong>Courier:</strong> {{ $order->tracking_courier ?: '—' }}</p>
                        <p class="mb-1 small"><strong>Tracking number:</strong> {{ $order->tracking_number }}</p>
                        @if ($order->tracking_url)
                            <a href="{{ $order->tracking_url }}" class="small" target="_blank" rel="noopener">Open courier tracking</a>
                        @endif
                    @else
                        <p class="mb-0 small text-secondary">Courier tracking details appear here once the order ships.</p>
                    @endif
                    @if ($order->adminNotes->isNotEmpty())
                        <div class="mt-3">
                            <h3 class="h6 fw-bold">Updates</h3>
                            <ul class="small mb-0">
                                @foreach ($order->adminNotes as $note)
                                    <li class="mb-1">{{ $note->body }} <span class="text-secondary">({{ $note->created_at->timezone(config('app.timezone'))->format('d M Y') }})</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="rkd-surface p-4">
                    <h2 class="h5 fw-bold mb-3">Items</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach ($order->items as $item)
                            <li class="d-flex justify-content-between gap-3 mb-2">
                                <span>{{ $item->name }} × {{ $item->qty }}</span>
                                <span>{{ $order->currency_symbol }}{{ number_format((float) $item->total, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Summary</h2>
                    <dl class="row small mb-0">
                        <dt class="col-6">Status</dt>
                        <dd class="col-6 text-end text-capitalize">{{ $order->status }}</dd>
                        <dt class="col-6">Payment</dt>
                        <dd class="col-6 text-end">{{ $order->payment_method }} / {{ $order->payment_status }}</dd>
                        <dt class="col-6">Subtotal</dt>
                        <dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->subtotal, 2) }}</dd>
                        <dt class="col-6">Shipping</dt>
                        <dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->shipping, 2) }}</dd>
                        <dt class="col-6">Tax</dt>
                        <dd class="col-6 text-end">{{ $order->currency_symbol }}{{ number_format((float) $order->tax, 2) }}</dd>
                        <dt class="col-6 fw-bold">Total</dt>
                        <dd class="col-6 text-end fw-bold">{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}</dd>
                    </dl>
                    @if ($order->awaitsOnlinePayment())
                        <a href="{{ route('checkout.pay', $order) }}" class="btn btn-rkd-orange w-100 mt-3">Complete payment</a>
                    @endif
                </div>
                <div class="rkd-surface p-4">
                    <h2 class="h5 fw-bold mb-3">Shipping to</h2>
                    @php($ship = $order->shipping_snapshot)
                    <p class="mb-1">{{ $ship['first_name'] ?? '' }} {{ $ship['last_name'] ?? '' }}</p>
                    <p class="mb-1 small">{{ $ship['line1'] ?? '' }}</p>
                    <p class="mb-0 small">{{ $ship['city'] ?? '' }} {{ $ship['postal_code'] ?? '' }} · {{ $ship['country_iso2'] ?? '' }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
