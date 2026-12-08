@extends('layouts.admin')

@section('title', 'Add attribute')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add attribute</h1>
    <form method="POST" action="{{ route('admin.attributes.store') }}" class="rkd-surface p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Name</label><input id="name" name="name" class="form-control" required value="{{ old('name') }}"></div>
            <div class="col-md-6"><label class="form-label" for="slug">Slug</label><input id="slug" name="slug" class="form-control" value="{{ old('slug') }}"></div>
            <div class="col-md-4"><label class="form-label" for="sort_order">Sort</label><input id="sort_order" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', 0) }}"></div>
            <div class="col-md-8 form-check mt-4"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', true))><label class="form-check-label" for="is_active">Active</label></div>
            <div class="col-12"><label class="form-label" for="values_text">Values (one per line)</label><textarea id="values_text" name="values_text" rows="6" class="form-control">{{ old('values_text') }}</textarea></div>
        </div>
        <button type="submit" class="btn btn-rkd-maroon mt-4">Create attribute</button>
        <a href="{{ route('admin.attributes.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
