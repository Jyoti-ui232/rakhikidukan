<footer class="rkd-footer mt-auto">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('home') }}" class="d-inline-flex mb-3">
                    <img src="{{ asset('images/branding/logo.jpg') }}" alt="{{ config('app.name') }}" class="rkd-logo" width="180" height="48">
                </a>
                <p class="mb-3">{{ config('app.name') }} sends rakhi and gifts. Prices follow the destination and currency selected in the header.</p>
                <x-storefront.newsletter-form :compact="true" />
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <h2 class="h6 rkd-footer-title">Shop</h2>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li><a href="{{ route('catalogue.index') }}">All gifts</a></li>
                    <li><a href="{{ route('categories.show', 'raksha-bandhan') }}">Raksha Bandhan</a></li>
                    <li><a href="{{ route('categories.show', 'designer-rakhi') }}">Designer rakhi</a></li>
                    <li><a href="{{ route('search') }}">Search gifts</a></li>
                </ul>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <h2 class="h6 rkd-footer-title">Account</h2>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    @auth
                        <li><a href="{{ route('account.dashboard') }}">My Account</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Log in</a></li>
                        <li><a href="{{ route('register') }}">Register</a></li>
                    @endauth
                    <li><a href="{{ route('wishlist') }}">Wishlist</a></li>
                    <li><a href="{{ route('cart') }}">Cart</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h2 class="h6 rkd-footer-title">Help</h2>
                <ul class="list-unstyled mb-3 d-grid gap-2">
                    @forelse (($storefront['footer_menu'] ?? []) as $item)
                        <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                    @empty
                        <li><a href="{{ route('blog.index') }}">Blog</a></li>
                        <li>Shipping details follow checkout rates.</li>
                    @endforelse
                    <li><a href="{{ route('contact.create') }}">Contact</a></li>
                    @if (filled($storefront['contact_email']))
                        <li><a href="mailto:{{ $storefront['contact_email'] }}">{{ $storefront['contact_email'] }}</a></li>
                    @endif
                    @if (filled($storefront['contact_phone'] ?? null))
                        <li>{{ $storefront['contact_phone'] }}</li>
                    @endif
                </ul>
                <h2 class="h6 rkd-footer-title">Shopping in</h2>
                <p class="mb-2">{{ $storefront['country']['name'] }} · {{ $storefront['currency']['code'] }}</p>
                @if (count($storefront['countries']) > 1)
                    <ul class="list-unstyled d-flex flex-wrap gap-2 mb-3 small">
                        @foreach ($storefront['countries'] as $destination)
                            @if (! empty($destination['slug']))
                                <li>
                                    <a href="{{ route('countries.landing', $destination['slug']) }}">
                                        {{ $destination['name'] }}
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                @if (count($storefront['social']) > 0)
                    <h2 class="h6 rkd-footer-title">Social</h2>
                    <ul class="list-unstyled d-flex flex-wrap gap-3 mb-0">
                        @foreach ($storefront['social'] as $link)
                            <li><a href="{{ $link['url'] }}" rel="noopener noreferrer">{{ $link['label'] }}</a></li>
                        @endforeach
                    </ul>
                @else
                    <p class="mb-0">Social links are not published yet.</p>
                @endif
            </div>
        </div>
        <p class="mb-0 mt-4 pt-3 border-top border-light-subtle">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
    </div>
</footer>
