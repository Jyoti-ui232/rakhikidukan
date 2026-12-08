@extends('layouts.admin')

@section('title', 'New banner')

@section('content')
    <h1 class="h3 fw-bold mb-4">New banner</h1>
    <div class="rkd-surface p-4" style="max-width: 48rem;">
        <form method="POST" action="{{ route('admin.cms.banners.store') }}" enctype="multipart/form-data">
            @include('admin.cms.banners._form', ['banner' => null])
            <button class="btn btn-rkd-maroon mt-3" type="submit">Create</button>
        </form>
    </div>
@endsection
