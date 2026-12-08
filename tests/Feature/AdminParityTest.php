<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BlogCategory;
use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\Storefront\StorefrontContext;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\CommerceSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::factory()->create([
            'email' => 'parity@example.com',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_customers_settings_roles_and_shell_are_available(): void
    {
        $admin = $this->superAdmin();
        $customer = User::factory()->create([
            'name' => 'Meera Shah',
            'email' => 'meera@example.com',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Customers')
            ->assertSee('Delivery slots')
            ->assertSee('Settings');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Meera Shah');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.customers.update', $customer), ['status' => 'blocked'])
            ->assertRedirect(route('admin.customers.show', $customer));

        $this->assertSame('blocked', $customer->fresh()->status);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [
                'announcement_enabled' => '1',
                'announcement_message' => 'Rakhi week',
                'contact_email' => 'desk@rakhikidukan.test',
                'contact_phone' => '9000000000',
                'instagram_url' => 'https://instagram.com/rakhikidukan',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $context = app(StorefrontContext::class)->forView();
        $this->assertSame('desk@rakhikidukan.test', $context['contact_email']);
        $this->assertSame('9000000000', $context['contact_phone']);
        $this->assertTrue($context['announcement']['enabled']);
        $this->assertSame('Rakhi week', $context['announcement']['message']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.roles.store'), [
                'name' => 'Support',
                'permissions' => ['enquiries.view'],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::findByName('Support', 'admin');
        $this->assertTrue($role->hasPermissionTo('enquiries.view'));

        $content = Admin::factory()->create();
        $content->assignRole('Content Manager');
        $this->actingAs($content, 'admin')
            ->get(route('admin.customers.index'))
            ->assertForbidden();
    }

    public function test_category_groups_blog_categories_gallery_sort_and_pincode_import(): void
    {
        $admin = $this->superAdmin();

        Category::query()->create([
            'name' => 'Diwali gifts',
            'slug' => 'diwali-gifts',
            'group_key' => 'festivals',
        ]);
        Category::query()->create([
            'name' => 'For brother',
            'slug' => 'for-brother-parity',
            'group_key' => 'by-relation',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.index', ['group' => 'festivals']))
            ->assertOk()
            ->assertSee('Diwali gifts')
            ->assertDontSee('For brother');

        $blogCategory = BlogCategory::query()->create([
            'name' => 'Notes',
            'slug' => 'notes',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.cms.blog.categories.update', $blogCategory), [
                'name' => 'Festive notes',
            ])
            ->assertRedirect();

        $this->assertSame('Festive notes', $blogCategory->fresh()->name);

        $product = Product::query()->create([
            'name' => 'Thread rakhi',
            'slug' => 'thread-rakhi-parity',
            'sku' => 'PARITY-1',
            'is_active' => true,
        ]);
        $first = ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'images/a.jpg',
            'sort_order' => 1,
            'is_primary' => true,
        ]);
        $second = ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'images/b.jpg',
            'sort_order' => 2,
            'is_primary' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'name' => 'Thread rakhi',
                'is_active' => '1',
                'requires_shipping' => '1',
                'image_sort' => [
                    $first->id => 9,
                    $second->id => 1,
                ],
            ])
            ->assertRedirect();

        $this->assertSame(9, $first->fresh()->sort_order);
        $this->assertSame(1, $second->fresh()->sort_order);

        $currency = Currency::query()->create([
            'name' => 'Rupee',
            'code' => 'INR',
            'symbol' => '₹',
            'decimal_places' => 2,
            'is_default' => true,
            'is_active' => true,
        ]);
        $country = Country::query()->create([
            'name' => 'India',
            'slug' => 'india',
            'iso2' => 'IN',
            'default_currency_id' => $currency->id,
            'is_default' => true,
            'is_active' => true,
        ]);

        $csv = UploadedFile::fake()->createWithContent(
            'pins.csv',
            "pattern,postal_from,postal_to,is_serviceable,extra_days,extra_fee,label\n,110001,110099,1,0,20,Central\n"
        );

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping.postal-codes.import'), [
                'country_id' => $country->id,
                'file' => $csv,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('postal_code_rules', [
            'country_id' => $country->id,
            'postal_from' => '110001',
            'postal_to' => '110099',
            'label' => 'Central',
        ]);
    }

    public function test_checkout_adds_the_selected_delivery_slot_fee(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();
        $slot = DeliverySlot::query()->create([
            'name' => 'Morning',
            'time_range' => '9:00-12:00',
            'type' => 'standard',
            'extra_charge' => 25,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->withSession([
            'storefront.country_iso2' => 'IN',
            'storefront.currency_code' => 'INR',
        ])->post(route('cart.store', $product), ['qty' => 1])->assertRedirect();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Morning');

        $expected = number_format($unit + 25, 2, '.', '');

        $this->post(route('checkout.store'), [
            'email' => 'guest@example.com',
            'shipping_first_name' => 'Asha',
            'shipping_last_name' => 'Sharma',
            'shipping_phone' => '9999999999',
            'shipping_line1' => '12 Festival Road',
            'shipping_city' => 'Jaipur',
            'shipping_state' => 'Rajasthan',
            'shipping_postal_code' => '302001',
            'shipping_country_iso2' => 'IN',
            'billing_same_as_shipping' => 1,
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'delivery_slot_id' => $slot->id,
            'expected_grand_total' => $expected,
            'idempotency_key' => 'parity-slot-001',
            'accept_terms' => 1,
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame($slot->id, $order->delivery_slot_id);
        $this->assertSame('Morning · 9:00-12:00', $order->delivery_slot_label);
        $this->assertSame('25.00', number_format((float) $order->delivery_slot_fee, 2, '.', ''));
        $this->assertSame($expected, number_format((float) $order->grand_total, 2, '.', ''));
    }
}
