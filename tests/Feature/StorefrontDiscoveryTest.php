<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\Storefront\RecentlyViewedStore;
use App\Services\Storefront\WishlistStore;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogueSeeder::class);
    }

    public function test_search_suggestions_return_matching_products(): void
    {
        $this->getJson(route('search.suggestions', ['q' => 'mith']))
            ->assertOk()
            ->assertJsonFragment(['label' => 'Assorted Mithai Box'])
            ->assertJsonStructure([
                'q',
                'suggestions' => [
                    ['type', 'label', 'url', 'meta'],
                ],
                'search_url',
                'popular',
            ]);
    }

    public function test_search_supports_filters_sort_and_no_results_page(): void
    {
        $this->get(route('search', [
            'q' => 'pearl',
            'sort' => 'relevance',
            'min_price' => 100,
            'max_price' => 5000,
        ]))
            ->assertOk()
            ->assertSee('Search results')
            ->assertSee('Pearl Thread Designer Rakhi')
            ->assertSee('Min price (INR)')
            ->assertSee('Gift wrap available');

        $this->get(route('search', ['q' => 'zzzz-no-match-phase-4']))
            ->assertOk()
            ->assertSee('No gifts match')
            ->assertSee('Popular searches')
            ->assertSee('Browse collections')
            ->assertSee('designer rakhi');
    }

    public function test_catalogue_price_and_gift_wrap_filters_refine_results(): void
    {
        $this->get(route('catalogue.index', [
            'min_price' => 1,
            'max_price' => 100000,
            'gift_wrap' => 1,
            'sort' => 'price_asc',
        ]))
            ->assertOk()
            ->assertSee('All gifts')
            ->assertSee('Gift wrap available');

        $this->get(route('catalogue.index', [
            'min_price' => 999999,
        ]))
            ->assertOk()
            ->assertSee('No gifts match these filters yet');
    }

    public function test_wishlist_add_remove_and_list_work(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->from(route('products.show', $product))
            ->post(route('wishlist.store', $product))
            ->assertRedirect()
            ->assertSessionHas('wishlist_status');

        $this->assertTrue(app(WishlistStore::class)->contains($product));

        $this->get(route('wishlist'))
            ->assertOk()
            ->assertSee('Wishlist')
            ->assertSee($product->name)
            ->assertSee('Remove')
            ->assertDontSee('Wishlist is not open yet');

        $this->from(route('wishlist'))
            ->delete(route('wishlist.destroy', $product))
            ->assertRedirect()
            ->assertSessionHas('wishlist_status');

        $this->assertFalse(app(WishlistStore::class)->contains($product));

        $this->get(route('wishlist'))
            ->assertOk()
            ->assertSee('No saved gifts yet');
    }

    public function test_wishlist_toggle_and_header_count(): void
    {
        $product = Product::query()->where('slug', 'assorted-mithai-box')->firstOrFail();

        $this->from(route('products.show', $product))
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Wishlist, 1 saved', false);

        $this->from(route('products.show', $product))
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertSame(0, app(WishlistStore::class)->count());
    }

    public function test_recently_viewed_products_appear_after_pdp_visits(): void
    {
        $first = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $second = Product::query()->where('slug', 'assorted-mithai-box')->firstOrFail();

        $this->get(route('products.show', $first))->assertOk();
        $this->get(route('products.show', $second))
            ->assertOk()
            ->assertSee('Recently viewed')
            ->assertSee($first->name);

        $this->assertContains(
            $first->id,
            app(RecentlyViewedStore::class)->ids()
        );

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Recently viewed')
            ->assertSee($second->name);
    }
}
