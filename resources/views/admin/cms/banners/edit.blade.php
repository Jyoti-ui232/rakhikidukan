@extends('layouts.admin')

@section('title', 'Edit banner')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold mb-0">Edit banner</h1>
        @can('cms.delete')
            <form method="POST" action="{{ route('admin.cms.banners.destroy', $banner) }}" onsubmit="return confirm('Delete banner?');">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
            </form>
        @endcan
    </div>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.cms.banners.update', $banner) }}" enctype="multipart/form-data">
            @method('PUT')
            @include('admin.cms.banners._form', ['banner' => $banner])
            <button class="btn btn-rkd-maroon mt-3" type="submit">Save</button>
        </form>
    </div>
@endsection
