@extends('layouts.storefront')

@section('title', 'Profile — '.config('app.name'))

@section('content')
    <div class="container py-5">
        <h1 class="h3 fw-bold mb-3">Profile</h1>
        @include('storefront.account.partials.nav')

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @include('storefront.partials.form-errors')

        <form method="POST" action="{{ route('account.profile.update') }}" class="rkd-surface p-4 col-lg-7">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="name">Name</label>
                <input id="name" name="name" class="form-control" required value="{{ old('name', $user->name) }}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" class="form-control" required value="{{ old('email', $user->email) }}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="phone">Phone</label>
                <input id="phone" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password (optional)</label>
                <input id="password" type="password" name="password" class="form-control" autocomplete="new-password">
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-rkd-maroon">Save profile</button>
        </form>
    </div>
@endsection
