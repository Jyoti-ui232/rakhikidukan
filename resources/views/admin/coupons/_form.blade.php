@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="code">Code</label>
        <input id="code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $coupon->code) }}" required maxlength="64">
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label" for="type">Type</label>
        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
            <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percent</option>
            <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed</option>
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label" for="value">Value</label>
        <input id="value" name="value" type="number" step="0.01" min="0.01" class="form-control @error('value') is-invalid @enderror" value="{{ old('value', $coupon->value) }}" required>
        @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="min_order">Min order</label>
        <input id="min_order" name="min_order" type="number" step="0.01" min="0" class="form-control @error('min_order') is-invalid @enderror" value="{{ old('min_order', $coupon->min_order) }}">
        @error('min_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="max_discount">Max discount</label>
        <input id="max_discount" name="max_discount" type="number" step="0.01" min="0" class="form-control @error('max_discount') is-invalid @enderror" value="{{ old('max_discount', $coupon->max_discount) }}">
        @error('max_discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="usage_limit">Usage limit</label>
        <input id="usage_limit" name="usage_limit" type="number" min="1" class="form-control @error('usage_limit') is-invalid @enderror" value="{{ old('usage_limit', $coupon->usage_limit) }}">
        @error('usage_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="usage_per_customer">Per customer</label>
        <input id="usage_per_customer" name="usage_per_customer" type="number" min="1" class="form-control @error('usage_per_customer') is-invalid @enderror" value="{{ old('usage_per_customer', $coupon->usage_per_customer) }}">
        @error('usage_per_customer')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="starts_at">Starts at</label>
        <input id="starts_at" name="starts_at" type="datetime-local" class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at', optional($coupon->starts_at)->format('Y-m-d\TH:i')) }}">
        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="ends_at">Ends at</label>
        <input id="ends_at" name="ends_at" type="datetime-local" class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at', optional($coupon->ends_at)->format('Y-m-d\TH:i')) }}">
        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" @checked(old('is_active', $coupon->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>
