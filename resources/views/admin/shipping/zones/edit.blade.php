@extends('layouts.admin')

@section('title', 'Edit zone')

@section('content')
    <p class="mb-1"><a href="{{ route('admin.shipping.methods.index') }}" class="small">&larr; Shipping</a></p>
    <h1 class="h3 fw-bold mb-4">Edit zone {{ $zone->name }}</h1>

    <div class="rkd-surface p-4" style="max-width: 40rem;">
        <form method="POST" action="{{ route('admin.shipping.zones.update', $zone) }}">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input name="name" class="form-control" value="{{ old('name', $zone->name) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Code</label>
                <input name="code" class="form-control" value="{{ old('code', $zone->code) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $zone->description) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Countries</label>
                <select name="country_ids[]" class="form-select" multiple size="8">
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected($zone->countries->contains('id', $country->id))>
                            {{ $country->name }} ({{ $country->iso2 }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $zone->is_active))>
                <label class="form-check-label" for="is_active">Active</label>
            </div>
            <button class="btn btn-rkd-maroon" type="submit">Save zone</button>
        </form>
    </div>
@endsection
