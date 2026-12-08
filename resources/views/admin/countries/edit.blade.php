@extends('layouts.admin')

@section('title', 'Edit country')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">Edit country</h1>
        @can('countries.delete')
            <form method="POST" action="{{ route('admin.countries.destroy', $country) }}" onsubmit="return confirm('Delete this country?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
            </form>
        @endcan
    </div>
    <form method="POST" action="{{ route('admin.countries.update', $country) }}" enctype="multipart/form-data" class="rkd-surface p-4">
        @csrf
        @method('PUT')
        @include('admin.countries._form', ['country' => $country])
        <button type="submit" class="btn btn-rkd-maroon mt-4">Save country</button>
        <a href="{{ route('admin.countries.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
