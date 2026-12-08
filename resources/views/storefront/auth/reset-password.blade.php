@extends('layouts.storefront')

@section('title', 'Reset password — '.config('app.name'))

@section('content')
    <div class="container rkd-auth-wrap py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="rkd-surface p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-4">Choose a new password</h1>
                    @include('storefront.partials.form-errors')
                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="form-control" required autocomplete="email">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">New password</label>
                            <input id="password" name="password" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">Confirm password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-rkd-orange w-100">Reset password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
