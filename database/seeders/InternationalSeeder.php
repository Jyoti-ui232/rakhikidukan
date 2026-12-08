<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Product;
use App\Models\ProductCountryAvailability;
use App\Models\ProductCountryPrice;
use App\Models\ProductPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class InternationalSeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'is_default' => true, 'sort_order' => 1],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_default' => false, 'sort_order' => 2],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'is_default' => false, 'sort_order' => 3],
            ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'is_default' => false, 'sort_order' => 4],
            ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => 'C$', 'is_default' => false, 'sort_order' => 5],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'د.إ', 'is_default' => false, 'sort_order' => 6],
        ];

        $currencyModels = [];
        foreach ($currencies as $def) {
            $currencyModels[$def['code']] = Currency::query()->updateOrCreate(
                ['code' => $def['code']],
                [
                    'name' => $def['name'],
                    'symbol' => $def['symbol'],
                    'decimal_places' => 2,
                    'is_default' => $def['is_default'],
                    'is_active' => true,
                    'sort_order' => $def['sort_order'],
                ]
            );
        }

        $countries = [
            [
                'name' => 'India',
                'slug' => 'india',
                'iso2' => 'IN',
                'iso3' => 'IND',
                'phone_code' => '+91',
                'currency' => 'INR',
                'is_default' => true,
                'shipping_enabled' => true,
                'tax_enabled' => true,
                'min_days' => 2,
                'max_days' => 5,
                'sort_order' => 1,
            ],
            [
                'name' => 'United States',
                'slug' => 'united-states',
                'iso2' => 'US',
                'iso3' => 'USA',
                'phone_code' => '+1',
                'currency' => 'USD',
                'is_default' => false,
                'shipping_enabled' => true,
                'tax_enabled' => false,
                'min_days' => 5,
                'max_days' => 10,
                'sort_order' => 2,
            ],
            [
                'name' => 'United Kingdom',
                'slug' => 'united-kingdom',
                'iso2' => 'GB',
                'iso3' => 'GBR',
                'phone_code' => '+44',
                'currency' => 'GBP',
                'is_default' => false,
                'shipping_enabled' => true,
                'tax_enabled' => false,
                'min_days' => 5,
                'max_days' => 10,
                'sort_order' => 3,
            ],
            [
                'name' => 'Australia',
                'slug' => 'australia',
                'iso2' => 'AU',
                'iso3' => 'AUS',
                'phone_code' => '+61',
                'currency' => 'AUD',
                'is_default' => false,
                'shipping_enabled' => true,
                'tax_enabled' => false,
                'min_days' => 6,
                'max_days' => 12,
                'sort_order' => 4,
            ],
            [
                'name' => 'Canada',
                'slug' => 'canada',
                'iso2' => 'CA',
                'iso3' => 'CAN',
                'phone_code' => '+1',
                'currency' => 'CAD',
                'is_default' => false,
                'shipping_enabled' => true,
                'tax_enabled' => false,
                'min_days' => 6,
                'max_days' => 12,
                'sort_order' => 5,
            ],
            [
                'name' => 'United Arab Emirates',
                'slug' => 'united-arab-emirates',
                'iso2' => 'AE',
                'iso3' => 'ARE',
                'phone_code' => '+971',
                'currency' => 'AED',
                'is_default' => false,
                'shipping_enabled' => true,
                'tax_enabled' => false,
                'min_days' => 4,
                'max_days' => 8,
                'sort_order' => 6,
            ],
        ];

        $countryModels = [];
        foreach ($countries as $def) {
            $countryModels[$def['iso2']] = Country::query()->updateOrCreate(
                ['iso2' => $def['iso2']],
                [
                    'name' => $def['name'],
                    'slug' => $def['slug'],
                    'iso3' => $def['iso3'],
                    'phone_code' => $def['phone_code'],
                    'flag_path' => null,
                    'default_currency_id' => $currencyModels[$def['currency']]->id,
                    'is_default' => $def['is_default'],
                    'is_active' => true,
                    'shipping_enabled' => $def['shipping_enabled'],
                    'tax_enabled' => $def['tax_enabled'],
                    'contact_email' => config('storefront.contact_email'),
                    'contact_phone' => null,
                    'delivery_estimate_min_days' => $def['min_days'],
                    'delivery_estimate_max_days' => $def['max_days'],
                    'sort_order' => $def['sort_order'],
                ]
            );
        }

        $rates = [
            ['from' => 'INR', 'to' => 'USD', 'rate' => '0.01200000'],
            ['from' => 'INR', 'to' => 'GBP', 'rate' => '0.00950000'],
            ['from' => 'INR', 'to' => 'AUD', 'rate' => '0.01800000'],
            ['from' => 'INR', 'to' => 'CAD', 'rate' => '0.01650000'],
            ['from' => 'INR', 'to' => 'AED', 'rate' => '0.04400000'],
            ['from' => 'USD', 'to' => 'INR', 'rate' => '83.33333300'],
            ['from' => 'GBP', 'to' => 'INR', 'rate' => '105.26315800'],
            ['from' => 'AUD', 'to' => 'INR', 'rate' => '55.55555600'],
            ['from' => 'CAD', 'to' => 'INR', 'rate' => '60.60606100'],
            ['from' => 'AED', 'to' => 'INR', 'rate' => '22.72727300'],
        ];

        $now = Carbon::now();
        foreach ($rates as $rate) {
            ExchangeRate::query()->updateOrCreate(
                [
                    'from_currency_id' => $currencyModels[$rate['from']]->id,
                    'to_currency_id' => $currencyModels[$rate['to']]->id,
                ],
                [
                    'rate' => $rate['rate'],
                    'source' => 'manual',
                    'fetched_at' => $now,
                ]
            );
        }

        $this->migrateInterimPrices($countryModels, $currencyModels);
    }

    /**
     * Copy Phase 3 interim product_prices onto product_country_prices without
     * overwriting any manual country price already present.
     *
     * @param  array<string, Country>  $countries
     * @param  array<string, Currency>  $currencies
     */
    private function migrateInterimPrices(array $countries, array $currencies): void
    {
        ProductPrice::query()->orderBy('id')->each(function (ProductPrice $interim) use ($countries, $currencies): void {
            $iso2 = strtoupper($interim->country_iso2);
            $code = strtoupper($interim->currency_code);

            if (! isset($countries[$iso2], $currencies[$code])) {
                return;
            }

            ProductCountryPrice::query()->firstOrCreate(
                [
                    'product_id' => $interim->product_id,
                    'country_id' => $countries[$iso2]->id,
                ],
                [
                    'currency_id' => $currencies[$code]->id,
                    'regular_price' => $interim->regular_price,
                    'sale_price' => $interim->sale_price,
                    'sale_starts_at' => $interim->sale_starts_at,
                    'sale_ends_at' => $interim->sale_ends_at,
                ]
            );

            ProductCountryAvailability::query()->updateOrCreate(
                [
                    'product_id' => $interim->product_id,
                    'country_id' => $countries[$iso2]->id,
                ],
                ['is_available' => true]
            );
        });
    }

    /**
     * Seed demo multi-country prices and availability for published products.
     * Safe to call after CatalogueSeeder; never overwrites existing country prices.
     */
    public static function seedDemoCountryPrices(): void
    {
        $india = Country::query()->where('iso2', 'IN')->first();
        $usa = Country::query()->where('iso2', 'US')->first();
        $uk = Country::query()->where('iso2', 'GB')->first();
        $usd = Currency::query()->where('code', 'USD')->first();
        $gbp = Currency::query()->where('code', 'GBP')->first();

        if (! $india || ! $usa || ! $uk || ! $usd || ! $gbp) {
            return;
        }

        $now = Carbon::now();

        Product::query()->orderBy('id')->each(function (Product $product) use ($india, $usa, $uk, $usd, $gbp, $now): void {
            $indiaPrice = ProductCountryPrice::query()
                ->where('product_id', $product->id)
                ->where('country_id', $india->id)
                ->first();

            if (! $indiaPrice) {
                return;
            }

            $inrAmount = (float) $indiaPrice->regular_price;
            $inrSale = $indiaPrice->sale_price !== null ? (float) $indiaPrice->sale_price : null;

            // Manual USA prices (not live FX overwrite).
            ProductCountryPrice::query()->firstOrCreate(
                [
                    'product_id' => $product->id,
                    'country_id' => $usa->id,
                ],
                [
                    'currency_id' => $usd->id,
                    'regular_price' => number_format(max(4.99, round($inrAmount * 0.012, 2)), 2, '.', ''),
                    'sale_price' => $inrSale !== null
                        ? number_format(max(3.99, round($inrSale * 0.012, 2)), 2, '.', '')
                        : null,
                    'sale_starts_at' => $inrSale !== null ? $now->copy()->subDay() : null,
                    'sale_ends_at' => $inrSale !== null ? $now->copy()->addMonths(2) : null,
                ]
            );

            ProductCountryAvailability::query()->updateOrCreate(
                ['product_id' => $product->id, 'country_id' => $usa->id],
                ['is_available' => true]
            );

            // Manual UK prices.
            ProductCountryPrice::query()->firstOrCreate(
                [
                    'product_id' => $product->id,
                    'country_id' => $uk->id,
                ],
                [
                    'currency_id' => $gbp->id,
                    'regular_price' => number_format(max(3.99, round($inrAmount * 0.0095, 2)), 2, '.', ''),
                    'sale_price' => $inrSale !== null
                        ? number_format(max(2.99, round($inrSale * 0.0095, 2)), 2, '.', '')
                        : null,
                    'sale_starts_at' => $inrSale !== null ? $now->copy()->subDay() : null,
                    'sale_ends_at' => $inrSale !== null ? $now->copy()->addMonths(2) : null,
                ]
            );

            ProductCountryAvailability::query()->updateOrCreate(
                ['product_id' => $product->id, 'country_id' => $uk->id],
                ['is_available' => true]
            );

            // AU/CA/AE: mark unavailable for demo (price optional later).
            foreach (['AU', 'CA', 'AE'] as $iso2) {
                $country = Country::query()->where('iso2', $iso2)->first();
                if (! $country) {
                    continue;
                }

                ProductCountryAvailability::query()->updateOrCreate(
                    ['product_id' => $product->id, 'country_id' => $country->id],
                    ['is_available' => false]
                );
            }

            ProductCountryAvailability::query()->updateOrCreate(
                ['product_id' => $product->id, 'country_id' => $india->id],
                ['is_available' => true]
            );
        });
    }
}
