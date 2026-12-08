@extends('layouts.storefront')

@section('title', 'Register — '.config('app.name'))

@section('content')
    <div class="container rkd-auth-wrap py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="rkd-surface p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-4">Create an account</h1>
                    @include('storefront.partials.form-errors')
                    <form method="POST" action="{{ route('register') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" class="form-control" required autofocus autocomplete="name">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" required autocomplete="email">
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone <span class="fw-normal">(optional)</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" class="form-control" autocomplete="tel">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" name="password" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">Confirm password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-rkd-orange w-100">Register</button>
                    </form>
                    <p class="mt-4 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
