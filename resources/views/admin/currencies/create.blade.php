@extends('layouts.admin')

@section('title', 'Add currency')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add currency</h1>
    <form method="POST" action="{{ route('admin.currencies.store') }}" class="rkd-surface p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="code">Code</label><input id="code" name="code" class="form-control" maxlength="3" required value="{{ old('code') }}"></div>
            <div class="col-md-4"><label class="form-label" for="name">Name</label><input id="name" name="name" class="form-control" required value="{{ old('name') }}"></div>
            <div class="col-md-4"><label class="form-label" for="symbol">Symbol</label><input id="symbol" name="symbol" class="form-control" required value="{{ old('symbol') }}"></div>
            <div class="col-md-4"><label class="form-label" for="decimal_places">Decimal places</label><input id="decimal_places" name="decimal_places" type="number" min="0" max="6" class="form-control" required value="{{ old('decimal_places', 2) }}"></div>
            <div class="col-md-4"><label class="form-label" for="sort_order">Sort</label><input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', 0) }}"></div>
            <div class="col-12">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', true))><label class="form-check-label" for="is_active">Active</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', false))><label class="form-check-label" for="is_default">Default currency</label></div>
            </div>
        </div>
        <button type="submit" class="btn btn-rkd-maroon mt-4">Create currency</button>
        <a href="{{ route('admin.currencies.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
