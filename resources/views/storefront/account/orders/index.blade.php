@extends('layouts.storefront')

@section('title', 'Orders — '.config('app.name'))

@section('content')
    <div class="container py-5">
        <h1 class="h3 fw-bold mb-3">Order history</h1>
        @include('storefront.account.partials.nav')

        <div class="rkd-surface p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Placed</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('account.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                    <div class="small text-secondary">{{ $order->items_count }} item{{ $order->items_count === 1 ? '' : 's' }}</div>
                                </td>
                                <td class="small">{{ optional($order->placed_at)->timezone(config('app.timezone'))->format('d M Y') }}</td>
                                <td class="small text-capitalize">{{ $order->status }}</td>
                                <td class="small">{{ $order->payment_method }} / {{ $order->payment_status }}</td>
                                <td class="text-end fw-semibold">{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-4 text-secondary">No orders yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $orders->links() }}
        </div>
    </div>
@endsection
