@extends('layouts.storefront')

@section('title', 'Log in — '.config('app.name'))

@section('content')
    <div class="container rkd-auth-wrap py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="rkd-surface p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-4">Log in</h1>
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @include('storefront.partials.form-errors')
                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" required autofocus autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        <button type="submit" class="btn btn-rkd-orange w-100">Log in</button>
                    </form>
                    <p class="mt-4 mb-1"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
                    <p class="mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
