@php
    $existingItems = old('items', isset($purchase) ? $purchase->items->map(fn ($item) => [
        'product_id' => $item->product_id,
        'variant_id' => $item->variant_id,
        'qty_ordered' => $item->qty_ordered,
        'unit_cost' => $item->unit_cost,
    ])->all() : [['product_id' => '', 'variant_id' => '', 'qty_ordered' => 1, 'unit_cost' => '']]);
@endphp

<div class="mb-3">
    <label for="supplier_id" class="form-label">Supplier</label>
    <select id="supplier_id" name="supplier_id" class="form-select" required>
        <option value="">Select…</option>
        @foreach ($suppliers as $supplier)
            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $purchase->supplier_id ?? request('supplier_id')) === (string) $supplier->id)>{{ $supplier->name }}</option>
        @endforeach
    </select>
    @error('supplier_id')<div class="text-danger small">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="warehouse_id" class="form-label">Warehouse</label>
    <select id="warehouse_id" name="warehouse_id" class="form-select" required>
        @foreach ($warehouses as $warehouse)
            <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', $purchase->warehouse_id ?? $defaultWarehouse->id) === (string) $warehouse->id)>{{ $warehouse->name }}</option>
        @endforeach
    </select>
</div>

<div class="mb-3">
    <label for="notes" class="form-label">Notes</label>
    <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $purchase->notes ?? '') }}</textarea>
</div>

<input type="hidden" name="currency_code" value="{{ old('currency_code', $purchase->currency_code ?? 'INR') }}">

<h2 class="h6 fw-bold mt-4">Lines</h2>
<p class="small text-secondary">Creating or ordering a PO does not change stock. Stock increases only when you receive.</p>

<div id="po-lines">
    @foreach ($existingItems as $index => $item)
        <div class="row g-2 align-items-end mb-2 po-line">
            <div class="col-md-5">
                <label class="form-label">Product</label>
                <select name="items[{{ $index }}][product_id]" class="form-select" required>
                    <option value="">Select…</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((string) ($item['product_id'] ?? '') === (string) $product->id)>{{ $product->name }} @if($product->sku)({{ $product->sku }})@endif</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Variant ID</label>
                <input type="number" name="items[{{ $index }}][variant_id]" class="form-control" value="{{ $item['variant_id'] ?? '' }}" placeholder="auto">
            </div>
            <div class="col-md-2">
                <label class="form-label">Qty</label>
                <input type="number" min="1" name="items[{{ $index }}][qty_ordered]" class="form-control" value="{{ $item['qty_ordered'] ?? 1 }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Unit cost</label>
                <input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_cost]" class="form-control" value="{{ $item['unit_cost'] ?? '' }}" required>
            </div>
        </div>
    @endforeach
</div>
@error('items')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
