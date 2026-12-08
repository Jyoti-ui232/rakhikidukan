<nav class="rkd-account-nav d-flex flex-wrap gap-2 mb-4" aria-label="Account sections">
    <a href="{{ route('account.dashboard') }}" class="btn btn-sm {{ request()->routeIs('account.dashboard') ? 'btn-rkd-maroon' : 'btn-outline-secondary' }}">Overview</a>
    <a href="{{ route('account.orders.index') }}" class="btn btn-sm {{ request()->routeIs('account.orders.*') ? 'btn-rkd-maroon' : 'btn-outline-secondary' }}">Orders</a>
    <a href="{{ route('account.addresses.index') }}" class="btn btn-sm {{ request()->routeIs('account.addresses.*') ? 'btn-rkd-maroon' : 'btn-outline-secondary' }}">Addresses</a>
    <a href="{{ route('account.profile.edit') }}" class="btn btn-sm {{ request()->routeIs('account.profile.*') ? 'btn-rkd-maroon' : 'btn-outline-secondary' }}">Profile</a>
</nav>
