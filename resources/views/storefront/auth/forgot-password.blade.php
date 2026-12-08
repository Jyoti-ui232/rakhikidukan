@extends('layouts.storefront')

@section('title', 'Forgot password — '.config('app.name'))

@section('content')
    <div class="container rkd-auth-wrap py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="rkd-surface p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-3">Forgot password</h1>
                    <p class="mb-4">Enter your email and we will send a reset link.</p>
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @include('storefront.partials.form-errors')
                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf
                        <div class="mb-4">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" required autofocus autocomplete="email">
                        </div>
                        <button type="submit" class="btn btn-rkd-orange w-100">Email reset link</button>
                    </form>
                    <p class="mt-4 mb-0"><a href="{{ route('login') }}">Back to log in</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
