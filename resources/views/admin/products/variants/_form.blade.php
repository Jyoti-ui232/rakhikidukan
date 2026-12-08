<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Variant name</label>
        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $variant?->name ?? '') }}" required>
    </div>
    <div class="col-md-3">
        <label for="sku" class="form-label">SKU</label>
        <input id="sku" name="sku" type="text" class="form-control" value="{{ old('sku', $variant?->sku ?? '') }}">
    </div>
    <div class="col-md-3">
        <label for="barcode" class="form-label">Barcode</label>
        <input id="barcode" name="barcode" type="text" class="form-control" value="{{ old('barcode', $variant?->barcode ?? '') }}">
    </div>
    <div class="col-md-3">
        <label for="sort_order" class="form-label">Sort</label>
        <input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $variant?->sort_order ?? 0) }}">
    </div>
    <div class="col-md-9">
        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', $variant?->is_default ?? false))>
            <label class="form-check-label" for="is_default">Default variant</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $variant?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
    <div class="col-12">
        <h2 class="h6 fw-bold">Attributes</h2>
        @forelse ($attributes as $attribute)
            <div class="mb-3">
                <label class="form-label" for="opt_{{ $attribute->slug }}">{{ $attribute->name }}</label>
                <select class="form-select" name="option_values[{{ $attribute->slug }}]" id="opt_{{ $attribute->slug }}">
                    <option value="">—</option>
                    @foreach ($attribute->values as $value)
                        <option value="{{ $value->value }}" @selected(old("option_values.{$attribute->slug}", $variant?->options[$attribute->slug] ?? null) === $value->value)>{{ $value->value }}</option>
                    @endforeach
                </select>
            </div>
        @empty
            <p class="text-secondary mb-0">Create attributes first under Attributes.</p>
        @endforelse
    </div>
</div>
