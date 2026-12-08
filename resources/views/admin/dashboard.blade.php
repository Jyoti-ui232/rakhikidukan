@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 fw-bold mb-1">Dashboard</h1>
    <p class="mb-4">Signed in as {{ auth('admin')->user()->name }} · {{ auth('admin')->user()->getRoleNames()->join(', ') }}</p>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="rkd-surface rkd-stat p-3">
                <div class="small text-uppercase">Paid revenue</div>
                <div class="fs-3 fw-bold">{{ $revenue_paid }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="rkd-surface rkd-stat p-3">
                <div class="small text-uppercase">Orders</div>
                <div class="fs-3 fw-bold">{{ $orders_total }}</div>
                <div class="small text-secondary">Pending {{ $orders_pending }} · Done {{ $orders_completed }} · Cancelled {{ $orders_cancelled }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="rkd-surface rkd-stat p-3">
                <div class="small text-uppercase">Customers</div>
                @can('customers.view')
                    <a href="{{ route('admin.customers.index') }}" class="fs-3 fw-bold text-decoration-none">{{ $customers }}</a>
                @else
                    <div class="fs-3 fw-bold">{{ $customers }}</div>
                @endcan
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="rkd-surface rkd-stat p-3">
                <div class="small text-uppercase">Catalogue</div>
                <div class="fs-3 fw-bold">{{ $active_products }}</div>
                <div class="small text-secondary">{{ $products }} total ·
                    @can('inventory.view')
                        <a href="{{ route('admin.inventory.low-stock') }}">Low stock {{ $low_stock }}</a>
                    @else
                        Low stock {{ $low_stock }}
                    @endcan
                    · Units {{ $inventory_units }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="rkd-surface p-4 h-100">
                <h2 class="h5 fw-bold">Monthly orders</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-end">Orders</th>
                                <th class="text-end">Paid revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($monthly_chart as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-end">{{ $row['orders'] }}</td>
                                    <td class="text-end">{{ $row['revenue'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="rkd-surface p-4 h-100">
                <h2 class="h5 fw-bold">Country sales (paid)</h2>
                @if ($country_sales->isEmpty())
                    <p class="mb-0 text-secondary">No paid orders yet.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($country_sales as $row)
                            <li class="d-flex justify-content-between py-2 border-bottom">
                                <span>{{ $row->country_name ?: $row->country_iso2 }}</span>
                                <span>{{ number_format((float) $row->revenue, 2) }} · {{ $row->order_count }} orders</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="rkd-surface p-4">
                <h2 class="h5 fw-bold">Recent orders</h2>
                @if ($recent_orders->isEmpty())
                    <p class="mb-0 text-secondary">No orders yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recent_orders as $order)
                                    <tr>
                                        <td>
                                            @can('orders.view')
                                                <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                            @else
                                                <div class="fw-semibold">{{ $order->order_number }}</div>
                                            @endcan
                                            <div class="small text-secondary">{{ optional($order->placed_at)->timezone(config('app.timezone'))?->format('d M Y H:i') }}</div>
                                        </td>
                                        <td><span class="badge text-bg-light">{{ $order->status }}</span></td>
                                        <td>{{ $order->payment_status }}</td>
                                        <td class="text-end">{{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="rkd-surface p-4 mb-4">
                <h2 class="h5 fw-bold">Bestsellers</h2>
                @if ($bestsellers->isEmpty())
                    <p class="mb-0 text-secondary">No products yet.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($bestsellers as $product)
                            <li class="d-flex justify-content-between py-2 border-bottom">
                                <span>{{ $product->name }}</span>
                                <span class="text-secondary">{{ $product->sales_count }} sold</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="rkd-surface p-4">
                <h2 class="h5 fw-bold">Recent activity</h2>
                @if ($recentActivity->isEmpty())
                    <p class="mb-0 text-secondary">No activity logged yet.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($recentActivity as $log)
                            <li class="py-2 border-bottom">
                                <div class="fw-semibold">{{ $log->action }}@if($log->module) · {{ $log->module }}@endif</div>
                                <div class="small text-secondary">
                                    {{ $log->admin?->name ?? 'System' }}
                                    · {{ $log->created_at?->timezone(config('app.timezone'))?->format('d M Y H:i') }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="rkd-surface p-4">
        <h2 class="h5 fw-bold">Launch settings</h2>
        <dl class="row mb-0">
            <dt class="col-sm-4">Admins</dt>
            <dd class="col-sm-8">{{ $admins }}</dd>
            <dt class="col-sm-4">Default country</dt>
            <dd class="col-sm-8">{{ config('commerce.default_country.name') }} ({{ config('commerce.default_country.iso2') }})</dd>
            <dt class="col-sm-4">Default currency</dt>
            <dd class="col-sm-8">{{ config('commerce.default_currency.name') }} ({{ config('commerce.default_currency.code') }})</dd>
            <dt class="col-sm-4">Guest checkout</dt>
            <dd class="col-sm-8">{{ config('commerce.guest_checkout') ? 'Enabled' : 'Disabled' }}</dd>
            <dt class="col-sm-4">Cash on delivery</dt>
            <dd class="col-sm-8">India only, where delivery is supported</dd>
            @can('settings.view')
                <dt class="col-sm-4">Store settings</dt>
                <dd class="col-sm-8"><a href="{{ route('admin.settings.index') }}">Announcement, contact, and social</a></dd>
            @endcan
        </dl>
    </div>
@endsection
