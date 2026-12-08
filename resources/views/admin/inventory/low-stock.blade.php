@extends('layouts.admin')

@section('title', 'Low stock')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Low stock alert</h1>
            <p class="mb-0 text-secondary">SKUs at or below their threshold in {{ $warehouse->name }}.</p>
        </div>
        <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary btn-sm">Back to inventory</a>
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="warehouse_id" class="form-label">Warehouse</label>
                <select id="warehouse_id" name="warehouse_id" class="form-select">
                    @foreach ($warehouses as $row)
                        <option value="{{ $row->id }}" @selected($warehouse->id === $row->id)>{{ $row->name }}</option>
                    @endforeach
                </select>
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
                        <th>SKU</th>
                        <th>Available</th>
                        <th>On hand</th>
                        <th>Reserved</th>
                        <th>Threshold</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($balances as $balance)
                        <tr>
                            <td class="fw-semibold">{{ $balance->product?->name }}</td>
                            <td>{{ $balance->variant?->sku ?: $balance->product?->sku }}</td>
                            <td>{{ $balance->availableQty() }}</td>
                            <td>{{ $balance->qty_on_hand }}</td>
                            <td>{{ $balance->qty_reserved }}</td>
                            <td>{{ $balance->low_stock_threshold }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No low-stock SKUs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $balances->links() }}</div>
    </div>
@endsection
