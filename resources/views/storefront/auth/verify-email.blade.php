@extends('layouts.storefront')

@section('title', 'Verify email — '.config('app.name'))

@section('content')
    <div class="container rkd-auth-wrap py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="rkd-surface p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-3">Verify your email</h1>
                    <p class="mb-4">We sent a verification link to your email address. Open it to use your account.</p>
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="btn btn-rkd-maroon">Resend verification email</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
