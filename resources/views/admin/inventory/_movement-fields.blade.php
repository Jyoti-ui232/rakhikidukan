@php
    $qtyName = $qtyName ?? 'qty';
    $qtyLabel = $qtyLabel ?? 'Quantity';
    $includeCost = $includeCost ?? false;
    $requireReason = $requireReason ?? false;
@endphp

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
    @error('variant_id')<div class="text-danger small">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="warehouse_id" class="form-label">Warehouse</label>
    <select id="warehouse_id" name="warehouse_id" class="form-select" required>
        @foreach ($warehouses as $warehouse)
            <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', $defaultWarehouse->id) === (string) $warehouse->id)>{{ $warehouse->name }}@if($warehouse->is_default) (default)@endif</option>
        @endforeach
    </select>
    @error('warehouse_id')<div class="text-danger small">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="{{ $qtyName }}" class="form-label">{{ $qtyLabel }}</label>
    <input id="{{ $qtyName }}" name="{{ $qtyName }}" type="number" class="form-control" value="{{ old($qtyName) }}" required @if($qtyName === 'qty') min="1" @endif>
    @error($qtyName)<div class="text-danger small">{{ $message }}</div>@enderror
</div>

@if ($includeCost)
    <div class="mb-3">
        <label for="unit_cost" class="form-label">Unit cost</label>
        <input id="unit_cost" name="unit_cost" type="number" step="0.01" min="0" class="form-control" value="{{ old('unit_cost') }}">
        @error('unit_cost')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
@endif

<div class="mb-3">
    <label for="reason" class="form-label">Reason @if($requireReason)<span class="text-danger">*</span>@endif</label>
    <input id="reason" name="reason" type="text" class="form-control" value="{{ old('reason') }}" @if($requireReason) required @endif>
    @error('reason')<div class="text-danger small">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="notes" class="form-label">Notes</label>
    <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
    @error('notes')<div class="text-danger small">{{ $message }}</div>@enderror
</div>
