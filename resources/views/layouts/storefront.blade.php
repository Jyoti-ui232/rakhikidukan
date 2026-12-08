<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @yield('meta')
    <link rel="icon" href="{{ asset('images/branding/favicon.jpg') }}" type="image/jpeg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="rkd-skip" href="#content">Skip to content</a>
    <x-storefront.announcement />
    <x-storefront.header />
    <main id="content" class="flex-grow-1">
        @yield('content')
    </main>
    <x-storefront.footer />
</body>
</html>
