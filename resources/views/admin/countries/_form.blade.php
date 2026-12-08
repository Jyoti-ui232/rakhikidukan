<div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="name">Name</label><input id="name" name="name" class="form-control" required value="{{ old('name', $country?->name ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="slug">Slug</label><input id="slug" name="slug" class="form-control" value="{{ old('slug', $country?->slug ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="iso2">ISO2</label><input id="iso2" name="iso2" class="form-control" maxlength="2" required value="{{ old('iso2', $country?->iso2 ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="iso3">ISO3</label><input id="iso3" name="iso3" class="form-control" maxlength="3" value="{{ old('iso3', $country?->iso3 ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="phone_code">Phone code</label><input id="phone_code" name="phone_code" class="form-control" value="{{ old('phone_code', $country?->phone_code ?? '') }}"></div>
    <div class="col-md-6">
        <label class="form-label" for="default_currency_id">Default currency</label>
        <select id="default_currency_id" name="default_currency_id" class="form-select" required>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->id }}" @selected((string) old('default_currency_id', $country?->default_currency_id ?? '') === (string) $currency->id)>{{ $currency->code }} — {{ $currency->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6"><label class="form-label" for="contact_email">Contact email</label><input id="contact_email" name="contact_email" type="email" class="form-control" value="{{ old('contact_email', $country?->contact_email ?? '') }}"></div>
    <div class="col-md-6"><label class="form-label" for="contact_phone">Contact phone</label><input id="contact_phone" name="contact_phone" class="form-control" value="{{ old('contact_phone', $country?->contact_phone ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="delivery_estimate_min_days">Min days</label><input id="delivery_estimate_min_days" name="delivery_estimate_min_days" type="number" min="0" class="form-control" value="{{ old('delivery_estimate_min_days', $country?->delivery_estimate_min_days ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="delivery_estimate_max_days">Max days</label><input id="delivery_estimate_max_days" name="delivery_estimate_max_days" type="number" min="0" class="form-control" value="{{ old('delivery_estimate_max_days', $country?->delivery_estimate_max_days ?? '') }}"></div>
    <div class="col-md-3"><label class="form-label" for="sort_order">Sort</label><input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $country?->sort_order ?? 0) }}"></div>
    <div class="col-md-6">
        <label class="form-label" for="flag">Flag image</label>
        <input id="flag" name="flag" type="file" accept="image/*" class="form-control">
        @isset($country)
            @if ($country->flag_path)
                <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_flag" id="remove_flag" value="1"><label class="form-check-label" for="remove_flag">Remove flag</label></div>
            @endif
        @endisset
    </div>
    <div class="col-12">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $country?->is_active ?? true))><label class="form-check-label" for="is_active">Active</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', $country?->is_default ?? false))><label class="form-check-label" for="is_default">Default country</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="shipping_enabled" id="shipping_enabled" value="1" @checked(old('shipping_enabled', $country?->shipping_enabled ?? true))><label class="form-check-label" for="shipping_enabled">Shipping enabled</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="tax_enabled" id="tax_enabled" value="1" @checked(old('tax_enabled', $country?->tax_enabled ?? false))><label class="form-check-label" for="tax_enabled">Tax enabled</label></div>
    </div>
</div>
