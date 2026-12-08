@extends('layouts.admin')

@section('title', 'Edit currency')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">Edit currency</h1>
        @can('currencies.delete')
            <form method="POST" action="{{ route('admin.currencies.destroy', $currency) }}" onsubmit="return confirm('Delete this currency?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
            </form>
        @endcan
    </div>

    <form method="POST" action="{{ route('admin.currencies.update', $currency) }}" class="rkd-surface p-4 mb-4">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="code">Code</label><input id="code" name="code" class="form-control" maxlength="3" required value="{{ old('code', $currency->code) }}"></div>
            <div class="col-md-4"><label class="form-label" for="name">Name</label><input id="name" name="name" class="form-control" required value="{{ old('name', $currency->name) }}"></div>
            <div class="col-md-4"><label class="form-label" for="symbol">Symbol</label><input id="symbol" name="symbol" class="form-control" required value="{{ old('symbol', $currency->symbol) }}"></div>
            <div class="col-md-4"><label class="form-label" for="decimal_places">Decimal places</label><input id="decimal_places" name="decimal_places" type="number" min="0" max="6" class="form-control" required value="{{ old('decimal_places', $currency->decimal_places) }}"></div>
            <div class="col-md-4"><label class="form-label" for="sort_order">Sort</label><input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $currency->sort_order) }}"></div>
            <div class="col-12">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $currency->is_active))><label class="form-check-label" for="is_active">Active</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', $currency->is_default))><label class="form-check-label" for="is_default">Default currency</label></div>
            </div>
        </div>
        <button type="submit" class="btn btn-rkd-maroon mt-4">Save currency</button>
        <a href="{{ route('admin.currencies.index') }}" class="btn btn-link">Cancel</a>
    </form>

    <div class="rkd-surface p-4">
        <h2 class="h5 fw-bold">Manual exchange rates</h2>
        <p class="small text-secondary">Rates power the admin price suggester only. Saving a rate never overwrites product country prices.</p>
        @if ($rates->isNotEmpty())
            <ul class="mb-4">
                @foreach ($rates as $rate)
                    <li>{{ $rate->fromCurrency->code }} → {{ $rate->toCurrency->code }}: {{ $rate->rate }} ({{ $rate->source }})</li>
                @endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('admin.currencies.rates.store', $currency) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-5">
                <label class="form-label" for="to_currency_id">To currency</label>
                <select id="to_currency_id" name="to_currency_id" class="form-select" required>
                    @foreach ($currencies as $other)
                        <option value="{{ $other->id }}">{{ $other->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="rate">Rate</label>
                <input id="rate" name="rate" type="number" step="0.00000001" min="0" class="form-control" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-rkd-orange w-100">Save rate</button>
            </div>
        </form>
    </div>
@endsection
