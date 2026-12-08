<nav class="rkd-admin-nav" aria-label="Admin">
    <p class="rkd-admin-section">Overview</p>
    @can('dashboard.view')
        <a class="rkd-admin-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
    @endcan
    @can('reports.view')
        <a class="rkd-admin-link {{ request()->routeIs('admin.reports.*') ? 'is-active' : '' }}" href="{{ route('admin.reports.index') }}">Reports</a>
    @endcan
    @can('activity.view')
        <a class="rkd-admin-link {{ request()->routeIs('admin.activity.*') ? 'is-active' : '' }}" href="{{ route('admin.activity.index') }}">Activity log</a>
    @endcan

    @if (auth('admin')->user()->can('products.view') || auth('admin')->user()->can('categories.view') || auth('admin')->user()->can('inventory.view'))
        <p class="rkd-admin-section">Catalogue</p>
        @can('products.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}" href="{{ route('admin.products.index') }}">Products</a>
            <a class="rkd-admin-link {{ request()->routeIs('admin.attributes.*') ? 'is-active' : '' }}" href="{{ route('admin.attributes.index') }}">Attributes</a>
        @endcan
        @can('categories.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}" href="{{ route('admin.categories.index') }}">Categories & occasions</a>
        @endcan
        @can('inventory.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.inventory.index') ? 'is-active' : '' }}" href="{{ route('admin.inventory.index') }}">Inventory</a>
            <a class="rkd-admin-link {{ request()->routeIs('admin.inventory.low-stock') ? 'is-active' : '' }}" href="{{ route('admin.inventory.low-stock') }}">Low stock</a>
            <a class="rkd-admin-link {{ request()->routeIs('admin.inventory.ledger') ? 'is-active' : '' }}" href="{{ route('admin.inventory.ledger') }}">Stock ledger</a>
        @endcan
    @endif

    @if (auth('admin')->user()->can('suppliers.view') || auth('admin')->user()->can('purchases.view'))
        <p class="rkd-admin-section">Procurement</p>
        @can('suppliers.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.suppliers.*') ? 'is-active' : '' }}" href="{{ route('admin.suppliers.index') }}">Suppliers</a>
        @endcan
        @can('purchases.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.purchases.*') ? 'is-active' : '' }}" href="{{ route('admin.purchases.index') }}">Purchases</a>
        @endcan
    @endif

    @if (auth('admin')->user()->can('orders.view') || auth('admin')->user()->can('customers.view') || auth('admin')->user()->can('coupons.view') || auth('admin')->user()->can('reviews.view') || auth('admin')->user()->can('enquiries.view'))
        <p class="rkd-admin-section">Sales</p>
        @can('orders.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}" href="{{ route('admin.orders.index') }}">Orders</a>
        @endcan
        @can('customers.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.customers.*') ? 'is-active' : '' }}" href="{{ route('admin.customers.index') }}">Customers</a>
        @endcan
        @can('coupons.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.coupons.*') ? 'is-active' : '' }}" href="{{ route('admin.coupons.index') }}">Coupons</a>
        @endcan
        @can('reviews.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}" href="{{ route('admin.reviews.index') }}">Reviews</a>
        @endcan
        @can('enquiries.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.enquiries.*') ? 'is-active' : '' }}" href="{{ route('admin.enquiries.index') }}">Enquiries</a>
        @endcan
    @endif

    @if (auth('admin')->user()->can('cms.view') || auth('admin')->user()->can('blogs.view'))
        <p class="rkd-admin-section">Content</p>
        @can('cms.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.cms.banners.*') ? 'is-active' : '' }}" href="{{ route('admin.cms.banners.index') }}">Banners</a>
            <a class="rkd-admin-link {{ request()->routeIs('admin.cms.pages.*') ? 'is-active' : '' }}" href="{{ route('admin.cms.pages.index') }}">Pages</a>
            <a class="rkd-admin-link {{ request()->routeIs('admin.cms.menus.*') ? 'is-active' : '' }}" href="{{ route('admin.cms.menus.index') }}">Menus</a>
            <a class="rkd-admin-link {{ request()->routeIs('admin.cms.homepage.*') ? 'is-active' : '' }}" href="{{ route('admin.cms.homepage.index') }}">Homepage</a>
        @endcan
        @can('blogs.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.cms.blog.*') ? 'is-active' : '' }}" href="{{ route('admin.cms.blog.index') }}">Blog</a>
        @endcan
    @endif

    @can('shipping.view')
        <p class="rkd-admin-section">Shipping</p>
        <a class="rkd-admin-link {{ request()->routeIs('admin.shipping.methods.*') || request()->routeIs('admin.shipping.zones.*') ? 'is-active' : '' }}" href="{{ route('admin.shipping.methods.index') }}">Methods & zones</a>
        <a class="rkd-admin-link {{ request()->routeIs('admin.shipping.postal-codes.*') ? 'is-active' : '' }}" href="{{ route('admin.shipping.postal-codes.index') }}">Pincodes</a>
        <a class="rkd-admin-link {{ request()->routeIs('admin.shipping.couriers.*') ? 'is-active' : '' }}" href="{{ route('admin.shipping.couriers.index') }}">Couriers</a>
        <a class="rkd-admin-link {{ request()->routeIs('admin.shipping.delivery-slots.*') ? 'is-active' : '' }}" href="{{ route('admin.shipping.delivery-slots.index') }}">Delivery slots</a>
    @endcan

    @if (auth('admin')->user()->can('countries.view') || auth('admin')->user()->can('currencies.view'))
        <p class="rkd-admin-section">Markets</p>
        @can('countries.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.countries.*') ? 'is-active' : '' }}" href="{{ route('admin.countries.index') }}">Countries</a>
        @endcan
        @can('currencies.view')
            <a class="rkd-admin-link {{ request()->routeIs('admin.currencies.*') ? 'is-active' : '' }}" href="{{ route('admin.currencies.index') }}">Currencies</a>
        @endcan
    @endif

    <p class="rkd-admin-section">Access</p>
    @can('settings.view')
        <a class="rkd-admin-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.index') }}">Settings</a>
    @endcan
    @can('admins.view')
        <a class="rkd-admin-link {{ request()->routeIs('admin.admins.*') ? 'is-active' : '' }}" href="{{ route('admin.admins.index') }}">Admin users</a>
    @endcan
    @can('roles.view')
        <a class="rkd-admin-link {{ request()->routeIs('admin.roles.*') ? 'is-active' : '' }}" href="{{ route('admin.roles.index') }}">Roles</a>
    @endcan
    <a class="rkd-admin-link {{ request()->routeIs('admin.profile.*') ? 'is-active' : '' }}" href="{{ route('admin.profile.edit') }}">My profile</a>
</nav>
