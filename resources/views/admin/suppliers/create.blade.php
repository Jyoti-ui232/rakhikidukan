@extends('layouts.admin')

@section('title', 'Add supplier')

@section('content')
    <h1 class="h3 fw-bold mb-4">Add supplier</h1>
    <div class="rkd-surface p-4" style="max-width: 40rem;">
        <form method="POST" action="{{ route('admin.suppliers.store') }}">
            @csrf
            @include('admin.suppliers._form', ['supplier' => null])
            <button class="btn btn-rkd-maroon" type="submit">Save</button>
            <a href="{{ route('admin.suppliers.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
@endsection
