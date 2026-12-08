<?php

namespace Tests\Feature;

use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontChromeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_the_storefront_chrome(): void
    {
        $this->seed(CatalogueSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Skip to content')
            ->assertSee('Deliver to')
            ->assertSee('India')
            ->assertSee('INR')
            ->assertSee('Search gifts')
            ->assertSee('Rakhi')
            ->assertSee('All gifts')
            ->assertSee('Pearl Thread Designer Rakhi')
            ->assertSee('Wishlist', false)
            ->assertSee('Cart', false)
            ->assertSee('Open menu', false)
            ->assertSee(asset('images/branding/logo.jpg'), false)
            ->assertSee('Social links are not published yet')
            ->assertSee('Festival reminders');
    }

    public function test_search_cart_and_wishlist_routes_stay_honest(): void
    {
        $this->seed(CatalogueSeeder::class);

        $this->get(route('search', ['q' => 'pearl thread']))
            ->assertOk()
            ->assertSee('Search results')
            ->assertSee('Pearl Thread Designer Rakhi')
            ->assertSee('noindex,follow', false)
            ->assertDontSee('Proceed to checkout');

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Your cart is empty')
            ->assertDontSee('Cart is not open yet');

        $this->get(route('wishlist'))
            ->assertOk()
            ->assertSee('Wishlist')
            ->assertSee('No saved gifts yet')
            ->assertDontSee('Wishlist is not open yet');
    }

    public function test_shopping_context_accepts_only_available_country_and_currency(): void
    {
        $this->seed(CatalogueSeeder::class);

        $this->from(route('home'))
            ->post(route('storefront.context.update'), [
                'country' => 'IN',
                'currency' => 'INR',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame('IN', session('storefront.country_iso2'));
        $this->assertSame('INR', session('storefront.currency_code'));

        $this->from(route('home'))
            ->post(route('storefront.context.update'), [
                'country' => 'US',
                'currency' => 'USD',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame('US', session('storefront.country_iso2'));
        $this->assertSame('USD', session('storefront.currency_code'));

        $this->from(route('home'))
            ->post(route('storefront.context.update'), [
                'country' => 'ZZ',
                'currency' => 'XXX',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['country', 'currency']);
    }
}
