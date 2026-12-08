<div class="mb-3">
    <label for="name" class="form-label">Name</label>
    <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $supplier?->name) }}" required>
    @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
</div>
<div class="row g-3">
    <div class="col-md-4">
        <label for="code" class="form-label">Code</label>
        <input id="code" name="code" type="text" class="form-control" value="{{ old('code', $supplier?->code) }}">
        @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $supplier?->email) }}">
    </div>
    <div class="col-md-4">
        <label for="phone" class="form-label">Phone</label>
        <input id="phone" name="phone" type="text" class="form-control" value="{{ old('phone', $supplier?->phone) }}">
    </div>
</div>
<div class="mb-3 mt-3">
    <label for="contact_name" class="form-label">Contact name</label>
    <input id="contact_name" name="contact_name" type="text" class="form-control" value="{{ old('contact_name', $supplier?->contact_name) }}">
</div>
<div class="mb-3">
    <label for="line1" class="form-label">Address line 1</label>
    <input id="line1" name="line1" type="text" class="form-control" value="{{ old('line1', $supplier?->line1) }}">
</div>
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="city" class="form-label">City</label>
        <input id="city" name="city" type="text" class="form-control" value="{{ old('city', $supplier?->city) }}">
    </div>
    <div class="col-md-4">
        <label for="state" class="form-label">State</label>
        <input id="state" name="state" type="text" class="form-control" value="{{ old('state', $supplier?->state) }}">
    </div>
    <div class="col-md-2">
        <label for="postal_code" class="form-label">Postal</label>
        <input id="postal_code" name="postal_code" type="text" class="form-control" value="{{ old('postal_code', $supplier?->postal_code) }}">
    </div>
    <div class="col-md-2">
        <label for="country_iso2" class="form-label">Country</label>
        <input id="country_iso2" name="country_iso2" type="text" maxlength="2" class="form-control" value="{{ old('country_iso2', $supplier?->country_iso2 ?? 'IN') }}">
    </div>
</div>
<div class="mb-3">
    <label for="gstin" class="form-label">GSTIN</label>
    <input id="gstin" name="gstin" type="text" class="form-control" value="{{ old('gstin', $supplier?->gstin) }}">
</div>
<div class="mb-3">
    <label for="notes" class="form-label">Notes</label>
    <textarea id="notes" name="notes" rows="3" class="form-control">{{ old('notes', $supplier?->notes) }}</textarea>
</div>
<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" @checked(old('is_active', $supplier?->is_active ?? true))>
    <label class="form-check-label" for="is_active">Active</label>
</div>
