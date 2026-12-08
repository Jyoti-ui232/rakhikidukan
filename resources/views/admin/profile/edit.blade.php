@extends('layouts.admin')

@section('title', 'My profile')

@section('content')
    <h1 class="h3 fw-bold mb-1">My profile</h1>
    <p class="mb-4 text-secondary">Update your name, email, and password.</p>

    <form method="POST" action="{{ route('admin.profile.update') }}" class="rkd-surface p-4 col-lg-8">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $admin->name) }}" required>
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $admin->email) }}" required>
            </div>
            <div class="col-12">
                <hr>
                <p class="small text-secondary mb-0">Leave password fields blank to keep your current password.</p>
            </div>
            <div class="col-md-4">
                <label for="current_password" class="form-label">Current password</label>
                <input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password">
            </div>
            <div class="col-md-4">
                <label for="password" class="form-label">New password</label>
                <input id="password" name="password" type="password" class="form-control" autocomplete="new-password">
            </div>
            <div class="col-md-4">
                <label for="password_confirmation" class="form-label">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="btn btn-rkd-maroon mt-4">Save profile</button>
    </form>
@endsection
