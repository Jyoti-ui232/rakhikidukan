<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CatalogueAttribute;
use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductCountryPrice;
use App\Models\ProductVariant;
use App\Services\Commerce\ExchangeRateSuggester;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'catalogue-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_admin_can_manage_categories_products_variants_and_attributes(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);

        $india = Country::query()->where('iso2', 'IN')->firstOrFail();
        $inr = Currency::query()->where('code', 'INR')->firstOrFail();
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name' => 'Designer rakhi',
                'slug' => 'designer-rakhi-admin',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'designer-rakhi-admin')->firstOrFail();

        $uploadDir = public_path('images/uploads/products');
        File::ensureDirectoryExists($uploadDir);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.products.store'), [
                'name' => 'Silk Thread Set',
                'slug' => 'silk-thread-set',
                'sku' => 'STS-001',
                'barcode' => '123456',
                'is_active' => '1',
                'requires_shipping' => '1',
                'category_ids' => [$category->id],
                'images' => [UploadedFile::fake()->image('rakhi.jpg', 400, 400)],
                'primary_image_index' => 0,
                'country_prices' => [
                    [
                        'country_id' => $india->id,
                        'currency_id' => $inr->id,
                        'regular_price' => '499.00',
                        'sale_price' => '',
                    ],
                ],
                'availability' => [
                    [
                        'country_id' => $india->id,
                        'is_available' => '1',
                    ],
                ],
            ]);

        $product = Product::query()->where('sku', 'STS-001')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertTrue($product->images()->where('is_primary', true)->exists());
        $this->assertDatabaseHas('product_country_prices', [
            'product_id' => $product->id,
            'country_id' => $india->id,
            'regular_price' => '499.00',
        ]);

        $beforeCount = ProductCountryPrice::query()->count();
        $suggestion = app(ExchangeRateSuggester::class)->suggestAmount('499.00', $inr, $usd);
        $this->assertNotNull($suggestion);
        $this->assertSame($beforeCount, ProductCountryPrice::query()->count());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.suggest-price'), [
                'amount' => '499.00',
                'from_currency_id' => $inr->id,
                'to_currency_id' => $usd->id,
            ])
            ->assertOk()
            ->assertJsonPath('note', 'Suggestion only. Manual country prices are never overwritten by exchange rates.');

        $this->assertSame($beforeCount, ProductCountryPrice::query()->count());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.attributes.store'), [
                'name' => 'Pack size',
                'slug' => 'pack-size',
                'is_active' => '1',
                'values_text' => "Single\nSet of 2",
            ])
            ->assertRedirect(route('admin.attributes.index'));

        $attribute = CatalogueAttribute::query()->where('slug', 'pack-size')->firstOrFail();
        $this->assertSame(2, $attribute->values()->count());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Set of 2',
                'sku' => 'STS-001-2',
                'is_active' => '1',
                'is_default' => '1',
                'option_values' => ['pack-size' => 'Set of 2'],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $variant = ProductVariant::query()->where('sku', 'STS-001-2')->firstOrFail();
        $this->assertSame(['pack-size' => 'Set of 2'], $variant->options);
    }

    public function test_admin_can_manage_countries_and_currencies_without_overwriting_prices(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);

        $inr = Currency::query()->where('code', 'INR')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.currencies.store'), [
                'name' => 'Test Dollar',
                'code' => 'TSD',
                'symbol' => 'T$',
                'decimal_places' => 2,
                'is_active' => '1',
                'sort_order' => 20,
            ])
            ->assertRedirect(route('admin.currencies.index'));

        $tsd = Currency::query()->where('code', 'TSD')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.currencies.rates.store', $inr), [
                'to_currency_id' => $tsd->id,
                'rate' => '0.01200000',
            ])
            ->assertRedirect();

        $priceCount = ProductCountryPrice::query()->count();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.countries.store'), [
                'name' => 'Testland',
                'slug' => 'testland',
                'iso2' => 'TL',
                'iso3' => 'TST',
                'default_currency_id' => $tsd->id,
                'is_active' => '1',
                'shipping_enabled' => '1',
                'sort_order' => 99,
            ])
            ->assertRedirect(route('admin.countries.index'));

        $this->assertDatabaseHas('countries', ['iso2' => 'TL', 'name' => 'Testland']);
        $this->assertSame($priceCount, ProductCountryPrice::query()->count());
    }

    public function test_product_manager_cannot_edit_countries(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(InternationalSeeder::class);

        $manager = Admin::factory()->create();
        $manager->assignRole('Product Manager');

        $this->actingAs($manager, 'admin')
            ->get(route('admin.countries.index'))
            ->assertForbidden();

        $this->actingAs($manager, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk();
    }

    protected function tearDown(): void
    {
        $dir = public_path('images/uploads');
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }

        parent::tearDown();
    }
}
