@extends('layouts.admin')

@section('title', 'Edit supplier')

@section('content')
    <h1 class="h3 fw-bold mb-4">Edit supplier</h1>
    <div class="rkd-surface p-4" style="max-width: 40rem;">
        <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}">
            @csrf
            @method('PUT')
            @include('admin.suppliers._form', ['supplier' => $supplier])
            <button class="btn btn-rkd-maroon" type="submit">Update</button>
            <a href="{{ route('admin.suppliers.show', $supplier) }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
@endsection
