@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Orders</h1>
            <p class="mb-0 text-secondary">Search, filter, and manage customer orders.</p>
        </div>
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Order #, email, phone, tracking">
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    @foreach (['placed','paid','processing','shipped','delivered','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="payment_status" class="form-label">Payment</label>
                <select id="payment_status" name="payment_status" class="form-select">
                    <option value="">All</option>
                    @foreach (['awaiting_payment','pending','paid','partially_refunded','refunded','failed','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="payment_method" class="form-label">Method</label>
                <select id="payment_method" name="payment_method" class="form-select">
                    <option value="">All</option>
                    @foreach (['razorpay','cod'] as $method)
                        <option value="{{ $method }}" @selected(request('payment_method') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="country_id" class="form-label">Country</label>
                <select id="country_id" name="country_id" class="form-select">
                    <option value="">All</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected((string) request('country_id') === (string) $country->id)>{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="from" class="form-label">From</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label for="to" class="form-label">To</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}" class="form-control">
            </div>
            <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Filter</button></div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Total</th>
                        <th>Placed</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="fw-semibold">{{ $order->order_number }}</td>
                            <td>
                                <div>{{ $order->user?->name ?: ($order->shipping_snapshot['first_name'] ?? 'Guest') }}</div>
                                <div class="small text-secondary">{{ $order->customerEmail() }}</div>
                            </td>
                            <td>{{ $order->country_iso2 }}</td>
                            <td><span class="badge text-bg-secondary text-capitalize">{{ $order->status }}</span></td>
                            <td class="small">{{ $order->payment_method }} / {{ $order->payment_status }}</td>
                            <td>{{ $order->currency_symbol }}{{ number_format((float) $order->grand_total, 2) }}</td>
                            <td class="small">{{ optional($order->placed_at)->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
                            <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-secondary">No orders match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    </div>
@endsection
