@props(['variant' => 'links'])

@if ($variant === 'tool')
    <details class="rkd-tool-menu">
        <summary class="rkd-tool">
            <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="M5.5 19.2a6.5 6.5 0 0 1 13 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            <span class="rkd-tool-label">Account</span>
        </summary>
        <div class="rkd-tool-panel">
            @auth
                <a href="{{ route('account.dashboard') }}">My Account</a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link rkd-account-button p-0">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </div>
    </details>
@else
    <nav class="rkd-account d-flex flex-wrap align-items-center gap-3" aria-label="Account">
        @auth
            <a href="{{ route('account.dashboard') }}">My Account</a>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-link rkd-account-button p-0">Log out</button>
            </form>
        @else
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('register') }}" class="btn btn-rkd-orange btn-sm">Register</a>
        @endauth
    </nav>
@endif
