@extends('layouts.admin')

@section('title', 'Edit '.$purchase->po_number)

@section('content')
    <h1 class="h3 fw-bold mb-4">Edit {{ $purchase->po_number }}</h1>
    <div class="rkd-surface p-4">
        <form method="POST" action="{{ route('admin.purchases.update', $purchase) }}">
            @csrf
            @method('PUT')
            @include('admin.purchases._form', ['purchase' => $purchase])
            <button class="btn btn-rkd-maroon mt-3" type="submit">Update draft</button>
            <a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-outline-secondary mt-3">Cancel</a>
        </form>
    </div>
@endsection
