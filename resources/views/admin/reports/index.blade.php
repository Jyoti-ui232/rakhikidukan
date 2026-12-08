@extends('layouts.admin')

@section('title', 'Reports')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Reports</h1>
            <p class="mb-0 text-secondary">Sales, orders, revenue, products, inventory, suppliers, and country — from live DB data.</p>
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1" for="from">From</label>
                <input id="from" type="date" name="from" class="form-control form-control-sm" value="{{ $from->toDateString() }}">
            </div>
            <div>
                <label class="form-label small mb-1" for="to">To</label>
                <input id="to" type="date" name="to" class="form-control form-control-sm" value="{{ $to->toDateString() }}">
            </div>
            <button class="btn btn-sm btn-rkd-maroon" type="submit">Apply</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="rkd-surface p-3"><div class="small text-secondary">Orders</div><div class="h4 mb-0">{{ $summary['orders_count'] }}</div></div></div>
        <div class="col-md-3"><div class="rkd-surface p-3"><div class="small text-secondary">Gross revenue</div><div class="h4 mb-0">{{ number_format((float) $summary['gross_revenue'], 2) }}</div></div></div>
        <div class="col-md-3"><div class="rkd-surface p-3"><div class="small text-secondary">Paid revenue</div><div class="h4 mb-0">{{ number_format((float) $summary['paid_revenue'], 2) }}</div></div></div>
        <div class="col-md-3"><div class="rkd-surface p-3"><div class="small text-secondary">Refunded</div><div class="h4 mb-0">{{ number_format((float) $summary['refunded_total'], 2) }}</div></div></div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        @can('reports.export')
            @foreach ([
                'orders' => 'Orders CSV',
                'revenue' => 'Revenue CSV',
                'products' => 'Products CSV',
                'inventory' => 'Inventory CSV',
                'suppliers' => 'Suppliers CSV',
                'country' => 'Country CSV',
            ] as $type => $label)
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.reports.export', ['type' => $type, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">{{ $label }}</a>
            @endforeach
        @endcan
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="rkd-surface p-3">
                <h2 class="h6 fw-bold">Orders / revenue by day</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Day</th><th>Orders</th><th>Revenue</th></tr></thead>
                        <tbody>
                            @forelse ($ordersByDay as $row)
                                <tr>
                                    <td>{{ $row->day }}</td>
                                    <td>{{ $row->orders_count }}</td>
                                    <td>{{ number_format((float) $row->revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">No orders in range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="rkd-surface p-3">
                <h2 class="h6 fw-bold">By country</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Country</th><th>Orders</th><th>Revenue</th></tr></thead>
                        <tbody>
                            @forelse ($byCountry as $row)
                                <tr>
                                    <td>{{ $row->country_name }} ({{ $row->country_iso2 }})</td>
                                    <td>{{ $row->orders_count }}</td>
                                    <td>{{ number_format((float) $row->revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">No country data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="rkd-surface p-3">
                <h2 class="h6 fw-bold">Top products</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Product</th><th>Qty</th><th>Revenue</th></tr></thead>
                        <tbody>
                            @forelse ($topProducts as $row)
                                <tr>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $row->qty_sold }}</td>
                                    <td>{{ number_format((float) $row->revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">No product sales.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="rkd-surface p-3">
                <h2 class="h6 fw-bold">Supplier spend</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Supplier</th><th>POs</th><th>Spend</th></tr></thead>
                        <tbody>
                            @forelse ($suppliers as $row)
                                <tr>
                                    <td>{{ $row->supplier_name }}</td>
                                    <td>{{ $row->purchases_count }}</td>
                                    <td>{{ number_format((float) $row->spend, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">No purchase spend in range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="rkd-surface p-3">
                <h2 class="h6 fw-bold">Inventory snapshot (first 40)</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Warehouse</th><th>SKU</th><th>Product</th><th>On hand</th><th>Reserved</th></tr></thead>
                        <tbody>
                            @forelse ($inventory as $row)
                                <tr>
                                    <td>{{ $row->warehouse?->code }}</td>
                                    <td>{{ $row->variant?->sku }}</td>
                                    <td>{{ $row->variant?->product?->name ?? $row->product?->name }}</td>
                                    <td>{{ $row->qty_on_hand }}</td>
                                    <td>{{ $row->qty_reserved }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary">No inventory balances.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
