@extends('layouts.admin')

@section('title', 'Stock movement')

@section('content')
    @php
        $titles = [
            'in' => 'Stock in',
            'out' => 'Stock out',
            'adjust' => 'Stock adjustment',
            'transfer' => 'Stock transfer',
        ];
    @endphp
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">{{ $titles[$type] ?? 'Stock movement' }}</h1>
        <p class="mb-0 text-secondary">
            @if ($type === 'adjust')
                Adjustments require a reason and are written to the ledger and activity log.
            @elseif ($type === 'transfer')
                Moves quantity between warehouses with transfer_out / transfer_in ledger rows.
            @else
                Movements use DB transactions and row locks; negative stock is blocked.
            @endif
        </p>
    </div>

    <div class="rkd-surface p-4" style="max-width: 42rem;">
        @if ($type === 'in')
            <form method="POST" action="{{ route('admin.inventory.stock-in') }}">
                @csrf
                @include('admin.inventory._movement-fields', ['includeCost' => true, 'qtyName' => 'qty'])
                <button class="btn btn-rkd-maroon" type="submit">Receive stock</button>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        @elseif ($type === 'out')
            <form method="POST" action="{{ route('admin.inventory.stock-out') }}">
                @csrf
                @include('admin.inventory._movement-fields', ['includeCost' => false, 'qtyName' => 'qty'])
                <button class="btn btn-rkd-maroon" type="submit">Issue stock</button>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        @elseif ($type === 'adjust')
            <form method="POST" action="{{ route('admin.inventory.adjust') }}">
                @csrf
                @include('admin.inventory._movement-fields', ['includeCost' => false, 'qtyName' => 'qty_change', 'qtyLabel' => 'Qty change (+/-)', 'requireReason' => true])
                <button class="btn btn-rkd-maroon" type="submit">Save adjustment</button>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        @else
            <form method="POST" action="{{ route('admin.inventory.transfer') }}">
                @csrf
                <div class="mb-3">
                    <label for="product_id" class="form-label">Product</label>
                    <select id="product_id" name="product_id" class="form-select" required>
                        <option value="">Select…</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }} @if($product->sku)({{ $product->sku }})@endif</option>
                        @endforeach
                    </select>
                    @error('product_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="variant_id" class="form-label">Variant ID <span class="text-secondary">(optional; default variant used)</span></label>
                    <input id="variant_id" name="variant_id" type="number" class="form-control" value="{{ old('variant_id') }}">
                </div>
                <div class="mb-3">
                    <label for="from_warehouse_id" class="form-label">From warehouse</label>
                    <select id="from_warehouse_id" name="from_warehouse_id" class="form-select" required>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) old('from_warehouse_id', $defaultWarehouse->id) === (string) $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                    @error('from_warehouse_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="to_warehouse_id" class="form-label">To warehouse</label>
                    <select id="to_warehouse_id" name="to_warehouse_id" class="form-select" required>
                        <option value="">Select…</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) old('to_warehouse_id') === (string) $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                    @error('to_warehouse_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="qty" class="form-label">Quantity</label>
                    <input id="qty" name="qty" type="number" min="1" class="form-control" value="{{ old('qty') }}" required>
                    @error('qty')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="reason" class="form-label">Reason</label>
                    <input id="reason" name="reason" type="text" class="form-control" value="{{ old('reason', 'Transfer') }}">
                </div>
                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
                <button class="btn btn-rkd-maroon" type="submit">Transfer</button>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        @endif
    </div>
@endsection
