<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\Product;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogueSeeder::class);
    }

    public function test_homepage_shows_catalogue_sections(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Rakhi Ki Dukan')
            ->assertSee('Featured categories')
            ->assertSee('Best sellers')
            ->assertSee('Trending now')
            ->assertSee('New arrivals')
            ->assertSee('Festival collections')
            ->assertSee('Gifts by relation')
            ->assertSee('Shop gifts')
            ->assertSee(asset('images/branding/logo.jpg'), false);
    }

    public function test_catalogue_lists_products_with_filters_and_sort(): void
    {
        $this->get(route('catalogue.index'))
            ->assertOk()
            ->assertSee('All gifts')
            ->assertSee('Pearl Thread Designer Rakhi')
            ->assertSee('₹');

        $this->get(route('catalogue.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSee('Sacred Thread Keepsake');

        $this->get(route('catalogue.index', ['category' => 'designer-rakhi']))
            ->assertOk()
            ->assertSee('Designer rakhi')
            ->assertSee('Kundan Classic Rakhi');
    }

    public function test_category_and_product_detail_pages_render(): void
    {
        $this->get(route('categories.show', 'raksha-bandhan'))
            ->assertOk()
            ->assertSee('Raksha Bandhan')
            ->assertSee('Pearl Thread Designer Rakhi');

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Shown for India in INR')
            ->assertSee('About this gift')
            ->assertSee('Related gifts')
            ->assertSee('Add to cart')
            ->assertSee('Save to wishlist');
    }

    public function test_search_finds_products_and_empty_results_are_clear(): void
    {
        $this->get(route('search', ['q' => 'mithai']))
            ->assertOk()
            ->assertSee('Assorted Mithai Box');

        $this->get(route('search', ['q' => 'zzzz-no-match']))
            ->assertOk()
            ->assertSee('No gifts match')
            ->assertSee('Popular searches');
    }

    public function test_newsletter_subscription_is_recorded(): void
    {
        $this->from(route('home'))
            ->post(route('newsletter.store'), [
                'email' => 'shopper@example.com',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('newsletter_status');

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'shopper@example.com',
        ]);

        $this->assertNotNull(
            NewsletterSubscriber::query()->where('email', 'shopper@example.com')->value('consented_at')
        );
    }

    public function test_inactive_or_missing_catalogue_entries_return_not_found(): void
    {
        Product::query()->where('slug', 'pearl-thread-designer-rakhi')->update(['is_active' => false]);

        $this->get(route('products.show', 'pearl-thread-designer-rakhi'))->assertNotFound();
        $this->get(route('categories.show', 'missing-category'))->assertNotFound();
    }
}
