<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Product;
use App\Models\ProductCountryAvailability;
use App\Models\ProductCountryPrice;
use App\Services\Commerce\ExchangeRateSuggester;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\InternationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontInternationalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
    }

    public function test_context_selector_reads_database_countries_and_currencies(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('United States')
            ->assertSee('USD')
            ->assertSee('United Kingdom')
            ->assertSee('GBP');

        $this->from(route('home'))
            ->post(route('storefront.context.update'), [
                'country' => 'US',
                'currency' => 'USD',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame('US', session('storefront.country_iso2'));
        $this->assertSame('USD', session('storefront.currency_code'));

        $this->withSession([
            'storefront.country_iso2' => 'US',
            'storefront.currency_code' => 'USD',
        ])->get(route('home'))
            ->assertOk()
            ->assertSee('Shopping for United States')
            ->assertSee('amounts in USD');
    }

    public function test_manual_country_prices_display_for_selected_destination(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $usa = Country::query()->where('iso2', 'US')->firstOrFail();
        $usdPrice = ProductCountryPrice::query()
            ->where('product_id', $product->id)
            ->where('country_id', $usa->id)
            ->firstOrFail();

        $this->withSession([
            'storefront.country_iso2' => 'US',
            'storefront.currency_code' => 'USD',
        ])->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Shown for United States in USD')
            ->assertSee('$')
            ->assertSee(number_format((float) $usdPrice->effectiveAmount(), 2));
    }

    public function test_unavailable_country_hides_product_from_catalogue(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $australia = Country::query()->where('iso2', 'AU')->firstOrFail();

        ProductCountryAvailability::query()->updateOrCreate(
            ['product_id' => $product->id, 'country_id' => $australia->id],
            ['is_available' => false]
        );

        $this->withSession([
            'storefront.country_iso2' => 'AU',
            'storefront.currency_code' => 'AUD',
        ])->get(route('catalogue.index'))
            ->assertOk()
            ->assertDontSee('Pearl Thread Designer Rakhi');

        $this->withSession([
            'storefront.country_iso2' => 'AU',
            'storefront.currency_code' => 'AUD',
        ])->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('not available for Australia');
    }

    public function test_country_landing_sets_context_and_lists_gifts(): void
    {
        $this->get(route('countries.landing', 'united-states'))
            ->assertOk()
            ->assertSee('Send rakhi to United States')
            ->assertSee('Pearl Thread Designer Rakhi');

        $this->assertSame('US', session('storefront.country_iso2'));
        $this->assertSame('USD', session('storefront.currency_code'));
    }

    public function test_exchange_rate_suggester_never_writes_prices(): void
    {
        $inr = Currency::query()->where('code', 'INR')->firstOrFail();
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();
        $india = Country::query()->where('iso2', 'IN')->firstOrFail();
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $before = ProductCountryPrice::query()->count();

        $indiaPrice = ProductCountryPrice::query()
            ->where('product_id', $product->id)
            ->where('country_id', $india->id)
            ->firstOrFail();

        $suggestion = app(ExchangeRateSuggester::class)->suggestFromPrice($indiaPrice, $usd);

        $this->assertNotNull($suggestion);
        $this->assertSame('USD', $suggestion['currency_code']);
        $this->assertTrue(ExchangeRate::query()->where('from_currency_id', $inr->id)->where('to_currency_id', $usd->id)->exists());
        $this->assertSame($before, ProductCountryPrice::query()->count());
    }

    public function test_invalid_destination_is_still_rejected(): void
    {
        $this->from(route('home'))
            ->post(route('storefront.context.update'), [
                'country' => 'ZZ',
                'currency' => 'XXX',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['country', 'currency']);
    }
}
