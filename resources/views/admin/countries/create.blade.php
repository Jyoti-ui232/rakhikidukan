@extends('layouts.admin')

@section('title', 'Add country')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add country</h1>
    <form method="POST" action="{{ route('admin.countries.store') }}" enctype="multipart/form-data" class="rkd-surface p-4">
        @csrf
        @include('admin.countries._form', ['country' => null])
        <button type="submit" class="btn btn-rkd-maroon mt-4">Create country</button>
        <a href="{{ route('admin.countries.index') }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
