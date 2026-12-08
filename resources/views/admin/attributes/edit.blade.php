@extends('layouts.admin')

@section('title', 'Edit attribute')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">Edit attribute</h1>
        @can('products.delete')
            <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete this attribute?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
            </form>
        @endcan
    </div>
    <form method="POST" action="{{ route('admin.attributes.update', $attribute) }}" class="rkd-surface p-4">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Name</label><input id="name" name="name" class="form-control" required value="{{ old('name', $attribute->name) }}"></div>
            <div class="col-md-6"><label class="form-label" for="slug">Slug</label><input id="slug" name="slug" class="form-control" value="{{ old('slug', $attribute->slug) }}"></div>
            <div class="col-md-4"><label class="form-label" for="sort_order">Sort</label><input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $attribute->sort_order) }}"></div>
            <div class="col-md-8 form-check mt-4"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $attribute->is_active))><label class="form-check-label" for="is_active">Active</label></div>
            <div class="col-12"><label class="form-label" for="values_text">Values (one per line)</label><textarea id="values_text" name="values_text" rows="6" class="form-control">{{ old('values_text', $attribute->values->pluck('value')->implode("\n")) }}</textarea></div>
        </div>
        <button type="submit" class="btn btn-rkd-maroon mt-4">Save attribute</button>
        <a href="{{ route('admin.attributes.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
