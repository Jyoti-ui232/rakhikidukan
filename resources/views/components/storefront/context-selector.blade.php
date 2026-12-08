<div class="rkd-context d-flex flex-wrap align-items-end gap-2">
    <form method="POST" action="{{ route('storefront.context.update') }}">
        @csrf
        <input type="hidden" name="currency" value="{{ $storefront['currency']['code'] }}">
        <div>
            <label class="form-label rkd-context-label" for="{{ $idPrefix }}-country">Deliver to</label>
            <select class="form-select form-select-sm" id="{{ $idPrefix }}-country" name="country">
                @foreach ($storefront['countries'] as $country)
                    <option value="{{ $country['iso2'] }}" @selected($storefront['country']['iso2'] === $country['iso2'])>
                        {{ $country['name'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-sm btn-rkd-orange">Apply</button>
    </form>
    <form method="POST" action="{{ route('storefront.context.update') }}">
        @csrf
        <input type="hidden" name="country" value="{{ $storefront['country']['iso2'] }}">
        <div>
            <label class="form-label rkd-context-label" for="{{ $idPrefix }}-currency">Currency</label>
            <select class="form-select form-select-sm" id="{{ $idPrefix }}-currency" name="currency" onchange="this.form.requestSubmit()">
                @foreach ($storefront['currencies'] as $currency)
                    <option value="{{ $currency['code'] }}" @selected($storefront['currency']['code'] === $currency['code'])>
                        {{ $currency['code'] }} ({{ $currency['symbol'] }})
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>
