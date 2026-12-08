@extends('layouts.admin')

@section('title', $customer->name)

@section('content')
    <p class="mb-1"><a href="{{ route('admin.customers.index') }}" class="small">&larr; Customers</a></p>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $customer->name }}</h1>
            <p class="mb-0 text-secondary">{{ $customer->email }}@if($customer->phone) · {{ $customer->phone }}@endif</p>
        </div>
        <span class="badge {{ $customer->isActive() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $customer->status }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Orders</h2>
                @if ($customer->orders->isEmpty())
                    <p class="mb-0 text-secondary">No orders yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr><th>Order</th><th>Status</th><th class="text-end">Total</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($customer->orders as $order)
                                    <tr>
                                        <td>
                                            @can('orders.view')
                                                <a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                            @else
                                                {{ $order->order_number }}
                                            @endcan
                                        </td>
                                        <td>{{ $order->status }}</td>
                                        <td class="text-end">{{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="rkd-surface p-4">
                <h2 class="h5 fw-bold mb-3">Addresses</h2>
                @forelse ($customer->addresses as $address)
                    <p class="mb-2">
                        <span class="fw-semibold text-capitalize">{{ $address->type }}</span>
                        @if ($address->is_default) · default @endif
                        <br>
                        {{ $address->line1 }}, {{ $address->city }} {{ $address->postal_code }}
                    </p>
                @empty
                    <p class="mb-0 text-secondary">No saved addresses.</p>
                @endforelse
            </div>
        </div>
        <div class="col-lg-4">
            @can('customers.update')
                <div class="rkd-surface p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">Account status</h2>
                    <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
                        @csrf
                        @method('PUT')
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-select mb-3">
                            <option value="active" @selected($customer->status === 'active')>Active</option>
                            <option value="blocked" @selected($customer->status === 'blocked')>Blocked</option>
                        </select>
                        <button class="btn btn-rkd-maroon btn-sm" type="submit">Save</button>
                    </form>
                </div>
            @endcan
            <div class="rkd-surface p-4">
                <h2 class="h5 fw-bold mb-3">Reviews</h2>
                @forelse ($customer->reviews as $review)
                    <p class="mb-2 small">{{ $review->rating }}/5 · {{ $review->status ?? 'submitted' }}</p>
                @empty
                    <p class="mb-0 text-secondary">No reviews.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
