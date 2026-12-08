<?php

namespace App\Services\Storefront;

use App\Models\Country;
use App\Models\Currency;
use App\Models\Setting;
use App\Models\Menu;
use App\Services\Commerce\CartManager;
use Illuminate\Support\Facades\Schema;

class StorefrontContext
{
    /**
     * Countries a shopper can choose. Prefers active DB records; falls back to commerce config.
     *
     * @return array<int, array{name: string, iso2: string, slug?: string, id?: int}>
     */
    public function countries(): array
    {
        if ($this->internationalTablesReady()) {
            $rows = Country::query()
                ->active()
                ->ordered()
                ->get(['id', 'name', 'iso2', 'slug']);

            if ($rows->isNotEmpty()) {
                return $rows->map(fn (Country $country): array => [
                    'id' => $country->id,
                    'name' => $country->name,
                    'iso2' => strtoupper($country->iso2),
                    'slug' => $country->slug,
                ])->all();
            }
        }

        $country = config('commerce.default_country');

        return [[
            'name' => (string) $country['name'],
            'iso2' => strtoupper((string) $country['iso2']),
            'slug' => strtolower((string) $country['iso2']) === 'in' ? 'india' : strtolower((string) $country['iso2']),
        ]];
    }

    /**
     * Currencies a shopper can choose. Prefers active DB records; falls back to commerce config.
     *
     * @return array<int, array{name: string, code: string, symbol: string, id?: int, decimal_places?: int}>
     */
    public function currencies(): array
    {
        if ($this->internationalTablesReady()) {
            $rows = Currency::query()
                ->active()
                ->ordered()
                ->get(['id', 'name', 'code', 'symbol', 'decimal_places']);

            if ($rows->isNotEmpty()) {
                return $rows->map(fn (Currency $currency): array => [
                    'id' => $currency->id,
                    'name' => $currency->name,
                    'code' => strtoupper($currency->code),
                    'symbol' => $currency->symbol,
                    'decimal_places' => (int) $currency->decimal_places,
                ])->all();
            }
        }

        $currency = config('commerce.default_currency');

        return [[
            'name' => (string) $currency['name'],
            'code' => strtoupper((string) $currency['code']),
            'symbol' => (string) $currency['symbol'],
            'decimal_places' => (int) ($currency['decimal_places'] ?? 2),
        ]];
    }

    /**
     * @return array<int, string>
     */
    public function countryCodes(): array
    {
        return array_column($this->countries(), 'iso2');
    }

    /**
     * @return array<int, string>
     */
    public function currencyCodes(): array
    {
        return array_column($this->currencies(), 'code');
    }

    /**
     * @return array{name: string, iso2: string, slug?: string, id?: int}
     */
    public function selectedCountry(): array
    {
        $selected = strtoupper((string) session('storefront.country_iso2', ''));
        foreach ($this->countries() as $country) {
            if ($country['iso2'] === $selected) {
                return $country;
            }
        }

        foreach ($this->countries() as $country) {
            if (($country['iso2'] ?? '') === strtoupper((string) config('commerce.default_country.iso2'))) {
                return $country;
            }
        }

        return $this->countries()[0];
    }

    /**
     * @return array{name: string, code: string, symbol: string, id?: int, decimal_places?: int}
     */
    public function selectedCurrency(): array
    {
        $selected = strtoupper((string) session('storefront.currency_code', ''));
        foreach ($this->currencies() as $currency) {
            if ($currency['code'] === $selected) {
                return $currency;
            }
        }

        $country = $this->selectedCountryModel();
        if ($country?->defaultCurrency) {
            $code = strtoupper($country->defaultCurrency->code);
            foreach ($this->currencies() as $currency) {
                if ($currency['code'] === $code) {
                    return $currency;
                }
            }
        }

        return $this->currencies()[0];
    }

    public function selectedCountryModel(): ?Country
    {
        if (! $this->internationalTablesReady()) {
            return null;
        }

        $iso2 = $this->selectedCountry()['iso2'];

        return Country::query()
            ->active()
            ->with('defaultCurrency')
            ->where('iso2', $iso2)
            ->first();
    }

    public function selectedCountryId(): ?int
    {
        $country = $this->selectedCountry();

        if (isset($country['id'])) {
            return (int) $country['id'];
        }

        return $this->selectedCountryModel()?->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function forView(): array
    {
        return [
            'announcement' => $this->announcement(),
            'menu' => $this->navigationMenu(),
            'footer_menu' => $this->cmsMenu('footer'),
            'header_menu' => $this->cmsMenu('header'),
            'countries' => $this->countries(),
            'currencies' => $this->currencies(),
            'country' => $this->selectedCountry(),
            'currency' => $this->selectedCurrency(),
            'contact_email' => $this->settingText('contact.email', (string) config('storefront.contact_email')),
            'contact_phone' => $this->settingText('contact.phone', ''),
            'social' => $this->socialLinks(),
            'wishlist_count' => app(WishlistStore::class)->count(),
            'cart_count' => app(CartManager::class)->itemCount(),
            'popular_searches' => config('storefront.discovery.popular_searches', []),
        ];
    }

    /**
     * Header navigation from the CMS menu at location "header".
     * Falls back to config groups when that menu has no visible items.
     *
     * @return list<array{label: string, url: string|null, children: list<array{label: string, url: string}>}>
     */
    private function navigationMenu(): array
    {
        $cms = $this->cmsNavigation('header');

        if ($cms !== []) {
            return $cms;
        }

        return $this->configNavigation();
    }

    /**
     * @return list<array{label: string, url: string|null, children: list<array{label: string, url: string}>}>
     */
    private function cmsNavigation(string $location): array
    {
        if (! Schema::hasTable('menus') || ! Schema::hasTable('menu_items')) {
            return [];
        }

        $menu = Menu::query()
            ->active()
            ->where('location', $location)
            ->with([
                'items' => fn ($query) => $query->active()->orderBy('sort_order')->with([
                    'children' => fn ($children) => $children->active()->orderBy('sort_order'),
                ]),
            ])
            ->first();

        if (! $menu) {
            return [];
        }

        $groups = [];

        foreach ($menu->items as $item) {
            $children = $item->children
                ->map(fn ($child): array => [
                    'label' => $child->label,
                    'url' => $child->resolvedUrl(),
                ])
                ->values()
                ->all();

            $url = $item->resolvedUrl();
            if ($url === '#') {
                $url = null;
            }

            if ($children === [] && $url === null) {
                continue;
            }

            $groups[] = [
                'label' => $item->label,
                'url' => $url,
                'children' => $children,
            ];
        }

        return $groups;
    }

    /**
     * @return list<array{label: string, url: string|null, children: list<array{label: string, url: string}>}>
     */
    private function configNavigation(): array
    {
        $groups = [[
            'label' => 'All gifts',
            'url' => route('catalogue.index'),
            'children' => [],
        ]];

        foreach (config('storefront.menu', []) as $group) {
            $children = [];
            foreach ($group['items'] ?? [] as $item) {
                $slug = $item['slug'] ?? null;
                if (! is_string($slug) || $slug === '') {
                    continue;
                }
                $children[] = [
                    'label' => (string) ($item['label'] ?? $slug),
                    'url' => route('categories.show', $slug),
                ];
            }

            if ($children === []) {
                continue;
            }

            $groups[] = [
                'label' => (string) ($group['label'] ?? 'Shop'),
                'url' => null,
                'children' => $children,
            ];
        }

        return $groups;
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private function cmsMenu(string $location): array
    {
        if (! Schema::hasTable('menus') || ! Schema::hasTable('menu_items')) {
            return [];
        }

        $menu = Menu::query()
            ->active()
            ->where('location', $location)
            ->with(['allItems' => fn ($q) => $q->active()->orderBy('sort_order')])
            ->first();

        if (! $menu) {
            return [];
        }

        return $menu->allItems
            ->whereNull('parent_id')
            ->values()
            ->map(fn ($item): array => [
                'label' => $item->label,
                'url' => $item->resolvedUrl(),
            ])
            ->all();
    }

    /**
     * @return array{enabled: bool, message: string}
     */
    private function announcement(): array
    {
        $config = config('storefront.announcement', []);
        $enabled = array_key_exists('enabled', $config) ? (bool) $config['enabled'] : false;
        $message = (string) ($config['message'] ?? '');

        if ($this->settingsReady() && Setting::has('announcement.enabled')) {
            $enabled = filter_var(Setting::getScalar('announcement.enabled'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($this->settingsReady() && Setting::has('announcement.message')) {
            $message = (string) Setting::getScalar('announcement.message', '');
        }

        return [
            'enabled' => $enabled,
            'message' => $message,
        ];
    }

    private function settingText(string $key, string $fallback): string
    {
        if (! $this->settingsReady() || ! Setting::has($key)) {
            return $fallback;
        }

        return (string) Setting::getScalar($key, '');
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private function socialLinks(): array
    {
        $defaults = collect(config('storefront.social', []))->keyBy('label');
        $links = [];

        foreach ([
            'Instagram' => 'social.instagram',
            'Facebook' => 'social.facebook',
            'YouTube' => 'social.youtube',
        ] as $label => $key) {
            if ($this->settingsReady() && Setting::has($key)) {
                $url = (string) Setting::getScalar($key, '');
            } else {
                $url = (string) ($defaults->get($label)['url'] ?? '');
            }

            if (filled($url)) {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }

        return $links;
    }

    private function settingsReady(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (\Throwable) {
            return false;
        }
    }

    private function internationalTablesReady(): bool
    {
        try {
            return Schema::hasTable('countries') && Schema::hasTable('currencies');
        } catch (\Throwable) {
            return false;
        }
    }
}
