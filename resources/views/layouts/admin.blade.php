<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/branding/favicon.jpg') }}" type="image/jpeg">
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="rkd-admin-body">
    <div class="rkd-admin-overlay" id="adminSidebarOverlay" hidden></div>
    <div class="rkd-admin-shell">
        <aside class="rkd-admin-sidebar" id="adminSidebar">
            <div class="rkd-admin-brand">
                <a href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('images/branding/logo.jpg') }}" alt="{{ config('app.name') }}" class="rkd-logo">
                </a>
                <p class="rkd-admin-brand-kicker">Admin</p>
            </div>
            @include('admin.partials.nav')
            <div class="rkd-admin-sidebar-foot">
                <div class="rkd-admin-user">
                    <span class="rkd-admin-avatar" aria-hidden="true">{{ strtoupper(substr(auth('admin')->user()->name ?? 'A', 0, 1)) }}</span>
                    <span>
                        <span class="rkd-admin-user-name">{{ auth('admin')->user()->name }}</span>
                        <span class="rkd-admin-user-role">{{ auth('admin')->user()->getRoleNames()->join(', ') ?: 'Admin' }}</span>
                    </span>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-rkd-orange btn-sm w-100">Log out</button>
                </form>
            </div>
        </aside>
        <div class="rkd-admin-main">
            <header class="rkd-admin-topbar">
                <button type="button" class="rkd-admin-menu" id="adminSidebarToggle" aria-controls="adminSidebar" aria-expanded="false">
                    Menu
                </button>
                <h1 class="rkd-admin-top-title">@yield('title', 'Admin')</h1>
                <div class="rkd-admin-top-meta">
                    <a href="{{ route('home') }}" target="_blank" rel="noopener">View store</a>
                    <time datetime="{{ now()->toDateString() }}">{{ now()->timezone(config('app.timezone'))->format('d M Y') }}</time>
                </div>
            </header>
            <div class="rkd-admin-content">
                @include('admin.partials.flash')
                @yield('content')
            </div>
        </div>
    </div>
    <script>
        (function () {
            var sidebar = document.getElementById('adminSidebar');
            var toggle = document.getElementById('adminSidebarToggle');
            var overlay = document.getElementById('adminSidebarOverlay');
            if (!sidebar || !toggle || !overlay) return;
            function setOpen(open) {
                sidebar.classList.toggle('is-open', open);
                overlay.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            toggle.addEventListener('click', function () { setOpen(!sidebar.classList.contains('is-open')); });
            overlay.addEventListener('click', function () { setOpen(false); });
        })();
    </script>
</body>
</html>
