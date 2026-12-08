@php
    $variant = $variant ?? 'desktop';
    $groups = $storefront['menu'] ?? [];
@endphp
<nav class="rkd-category-nav rkd-category-nav-{{ $variant }}" aria-label="{{ $variant === 'mobile' ? 'Mobile categories' : 'Product categories' }}">
    <div class="rkd-nav-branch rkd-nav-hover">
        @foreach ($groups as $group)
            @include('components.storefront.partials.nav-group', ['group' => $group, 'mode' => 'hover'])
        @endforeach
    </div>
    <div class="rkd-nav-branch rkd-nav-tap">
        @foreach ($groups as $group)
            @include('components.storefront.partials.nav-group', ['group' => $group, 'mode' => 'tap'])
        @endforeach
    </div>
</nav>
