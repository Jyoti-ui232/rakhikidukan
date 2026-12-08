@extends('layouts.storefront')

@section('title', 'My Account — '.config('app.name'))

@section('content')
    <div class="container py-5">
        <p class="text-uppercase small fw-semibold mb-1" style="color: var(--rkd-maroon); letter-spacing: 0.06em;">{{ config('app.name') }}</p>
        <h1 class="h3 fw-bold mb-3">My Account</h1>
        @include('storefront.account.partials.nav')

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="rkd-surface p-4 h-100">
                    <h2 class="h5 fw-bold mb-3">Profile</h2>
                    <p class="mb-1"><strong>{{ $user->name }}</strong></p>
                    <p class="mb-1">{{ $user->email }}</p>
                    @if ($user->phone)
                        <p class="mb-3">{{ $user->phone }}</p>
                    @else
                        <p class="mb-3 text-secondary">No phone on file</p>
                    @endif
                    <a href="{{ route('account.profile.edit') }}" class="btn btn-outline-secondary btn-sm">Edit profile</a>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="rkd-surface p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Recent orders</h2>
                        <a href="{{ route('account.orders.index') }}" class="small">View all ({{ $orderCount }})</a>
                    </div>
                    @forelse ($recentOrders as $order)
                        <div class="d-flex flex-wrap justify-content-between gap-2 py-2 border-bottom">
                            <div>
                                <a href="{{ route('account.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                <div class="small text-secondary">{{ optional($order->placed_at)->timezone(config('app.timezone'))->format('d M Y, H:i') }} · {{ $order->status }} / {{ $order->payment_status }}</div>
                            </div>
                            <div class="fw-semibold">{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}</div>
                        </div>
                    @empty
                        <p class="mb-0 text-secondary">No orders yet.</p>
                    @endforelse
                </div>
                <div class="rkd-surface p-4">
                    <h2 class="h5 fw-bold mb-2">Addresses</h2>
                    <p class="mb-3 text-secondary">{{ $addressCount }} saved address{{ $addressCount === 1 ? '' : 'es' }}.</p>
                    <a href="{{ route('account.addresses.index') }}" class="btn btn-rkd-maroon btn-sm">Manage addresses</a>
                </div>
            </div>
        </div>
    </div>
@endsection
