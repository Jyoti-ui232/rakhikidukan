@extends('layouts.admin')

@section('title', 'Inventory')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Inventory</h1>
            <p class="mb-0 text-secondary">Balances at {{ $warehouse->name }} (on hand, reserved, available).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('inventory.view')
                <a href="{{ route('admin.inventory.low-stock') }}" class="btn btn-outline-secondary btn-sm">Low stock</a>
                <a href="{{ route('admin.inventory.ledger') }}" class="btn btn-outline-secondary btn-sm">Ledger</a>
            @endcan
            @can('inventory.create')
                <a href="{{ route('admin.inventory.movement.create', ['type' => 'in']) }}" class="btn btn-rkd-maroon btn-sm">Stock in</a>
                <a href="{{ route('admin.inventory.movement.create', ['type' => 'out']) }}" class="btn btn-outline-secondary btn-sm">Stock out</a>
            @endcan
            @can('inventory.adjust')
                <a href="{{ route('admin.inventory.movement.create', ['type' => 'adjust']) }}" class="btn btn-outline-secondary btn-sm">Adjust</a>
            @endcan
            @can('inventory.update')
                <a href="{{ route('admin.inventory.movement.create', ['type' => 'transfer']) }}" class="btn btn-outline-secondary btn-sm">Transfer</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Product or SKU">
            </div>
            <div class="col-md-3">
                <label for="warehouse_id" class="form-label">Warehouse</label>
                <select id="warehouse_id" name="warehouse_id" class="form-select">
                    @foreach ($warehouses as $row)
                        <option value="{{ $row->id }}" @selected($warehouse->id === $row->id)>{{ $row->name }}@if($row->is_default) (default)@endif</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" value="1" id="low_only" name="low_only" @checked(request()->boolean('low_only'))>
                    <label class="form-check-label" for="low_only">Low stock only</label>
                </div>
            </div>
            <div class="col-md-2"><button class="btn btn-rkd-maroon w-100" type="submit">Filter</button></div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Variant / SKU</th>
                        <th>On hand</th>
                        <th>Reserved</th>
                        <th>Available</th>
                        <th>Threshold</th>
                        <th>Avg cost</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($balances as $balance)
                        <tr class="{{ $balance->isLowStock() ? 'table-warning' : '' }}">
                            <td class="fw-semibold">{{ $balance->product?->name }}</td>
                            <td>
                                {{ $balance->variant?->name }}
                                <div class="small text-secondary">{{ $balance->variant?->sku ?: $balance->product?->sku }}</div>
                            </td>
                            <td>{{ $balance->qty_on_hand }}</td>
                            <td>{{ $balance->qty_reserved }}</td>
                            <td>{{ $balance->availableQty() }}</td>
                            <td>
                                @can('inventory.update')
                                    <form method="POST" action="{{ route('admin.inventory.threshold', $balance) }}" class="d-flex gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" min="0" name="low_stock_threshold" value="{{ $balance->low_stock_threshold }}" class="form-control form-control-sm" style="max-width:5rem">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
                                    </form>
                                @else
                                    {{ $balance->low_stock_threshold }}
                                @endcan
                            </td>
                            <td>{{ $balance->avg_unit_cost !== null ? number_format((float) $balance->avg_unit_cost, 2) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-secondary">No inventory balances yet. Use Stock in to create the first ledger entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $balances->links() }}</div>
    </div>
@endsection
