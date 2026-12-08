<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin log in — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/branding/favicon.jpg') }}" type="image/jpeg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="container rkd-auth-wrap py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="text-center mb-4">
                    <a href="{{ route('home') }}">
                        <img src="{{ asset('images/branding/logo.jpg') }}" alt="{{ config('app.name') }}" class="rkd-logo">
                    </a>
                </div>
                <div class="rkd-surface p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-4">Admin log in</h1>
                    @include('storefront.partials.form-errors')
                    <form method="POST" action="{{ route('admin.login') }}">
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
                        <button type="submit" class="btn btn-rkd-maroon w-100">Log in</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
