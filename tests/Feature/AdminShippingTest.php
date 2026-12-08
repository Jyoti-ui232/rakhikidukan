<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Country;
use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PostalCodeRule;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\Commerce\ShippingResolver;
use App\Services\Shipping\PostalCodeService;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\CommerceSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminShippingTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'shipping-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_zones_rates_free_shipping_and_pincode_rules(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CommerceSeeder::class);

        $india = Country::query()->where('iso2', 'IN')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping.zones.store'), [
                'name' => 'India metro',
                'code' => 'in-metro',
                'is_active' => '1',
                'country_ids' => [$india->id],
            ])
            ->assertRedirect();

        $zone = ShippingZone::query()->where('code', 'in-metro')->firstOrFail();
        $this->assertTrue($zone->countries->contains('id', $india->id));

        $method = ShippingMethod::query()->where('code', 'standard')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping.methods.rates.store', $method), [
                'country_id' => $india->id,
                'shipping_zone_id' => $zone->id,
                'price' => '80.00',
                'free_over_amount' => '999.00',
                'estimate_min_days' => 2,
                'estimate_max_days' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shipping_rates', [
            'shipping_method_id' => $method->id,
            'country_id' => $india->id,
            'price' => '80.00',
            'free_over_amount' => '999.00',
        ]);

        $resolver = app(ShippingResolver::class);
        $paid = $resolver->resolve($india->id, 'IN', '500.00', 'standard');
        $this->assertSame('80.00', $paid['amount']);
        $this->assertFalse($paid['free_shipping']);

        $free = $resolver->resolve($india->id, 'IN', '1200.00', 'standard');
        $this->assertSame('0.00', $free['amount']);
        $this->assertTrue($free['free_shipping']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping.postal-codes.store'), [
                'country_id' => $india->id,
                'postal_from' => '400001',
                'postal_to' => '400100',
                'is_serviceable' => '1',
                'extra_fee' => '25.00',
                'extra_days' => 1,
                'label' => 'Mumbai band',
            ])
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping.postal-codes.store'), [
                'country_id' => $india->id,
                'pattern' => '^999',
                'is_serviceable' => '0',
                'label' => 'Blocked',
            ])
            ->assertRedirect();

        $postal = app(PostalCodeService::class);
        $ok = $postal->check($india->id, '400050');
        $this->assertTrue($ok['serviceable']);
        $this->assertSame('25.00', $ok['extra_fee']);

        $blocked = $postal->check($india->id, '999001');
        $this->assertFalse($blocked['serviceable']);

        $withExtra = $resolver->resolve($india->id, 'IN', '500.00', 'standard', '400050');
        $this->assertSame('105.00', $withExtra['amount']);
    }

    public function test_manual_booking_refuses_and_manual_tracking_has_no_label(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);

        $courier = Courier::query()->where('code', 'manual')->firstOrFail();
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $user = User::factory()->create(['email_verified_at' => now(), 'status' => 'active']);

        $order = Order::query()->create([
            'order_number' => 'RKD-SHIP-'.uniqid(),
            'user_id' => $user->id,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => '100.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '100.00',
            'billing_snapshot' => ['first_name' => 'A', 'last_name' => 'B', 'line1' => '1', 'city' => 'Mumbai', 'postal_code' => '400001', 'country_iso2' => 'IN'],
            'shipping_snapshot' => ['first_name' => 'A', 'last_name' => 'B', 'line1' => '1', 'city' => 'Mumbai', 'postal_code' => '400001', 'country_iso2' => 'IN'],
            'placed_at' => now(),
            'paid_at' => now(),
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'qty' => 1,
            'unit_price' => '100.00',
            'tax' => '0.00',
            'discount' => '0.00',
            'total' => '100.00',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.shipments.store', $order), [
                'courier_id' => $courier->id,
            ])
            ->assertRedirect();

        $shipment = Shipment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertFalse($shipment->booking_confirmed);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.shipments.book', [$order, $shipment]))
            ->assertSessionHasErrors('courier');

        $shipment->refresh();
        $this->assertNull($shipment->label_url);
        $this->assertNull($shipment->label_path);
        $this->assertFalse($shipment->booking_confirmed);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.shipments.tracking', [$order, $shipment]), [
                'tracking_number' => 'REALAWB999',
                'courier_id' => $courier->id,
            ])
            ->assertRedirect();

        $shipment->refresh();
        $order->refresh();
        $this->assertSame('REALAWB999', $shipment->tracking_number);
        $this->assertFalse($shipment->booking_confirmed);
        $this->assertNull($shipment->label_path);
        $this->assertSame('REALAWB999', $order->tracking_number);
        $this->assertSame('shipped', $order->status);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.shipments.events.store', [$order, $shipment]), [
                'status' => 'out_for_delivery',
                'description' => 'Out for delivery',
                'location' => 'Mumbai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shipment_tracking_events', [
            'shipment_id' => $shipment->id,
            'status' => 'out_for_delivery',
        ]);
    }

    public function test_http_stub_stores_label_only_when_provider_confirms(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);

        config([
            'shipping.providers.http_stub.enabled' => true,
            'shipping.providers.http_stub.base_url' => 'https://courier.test/api',
            'shipping.providers.http_stub.api_key' => 'test-key',
        ]);

        $courier = Courier::query()->create([
            'name' => 'Stub Express',
            'code' => 'stub-express',
            'provider' => 'http_stub',
            'supports_booking' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $user = User::factory()->create(['email_verified_at' => now(), 'status' => 'active']);
        $order = Order::query()->create([
            'order_number' => 'RKD-STUB-'.uniqid(),
            'user_id' => $user->id,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => '100.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '100.00',
            'billing_snapshot' => ['first_name' => 'A', 'last_name' => 'B', 'line1' => '1', 'city' => 'Mumbai', 'postal_code' => '400001', 'country_iso2' => 'IN'],
            'shipping_snapshot' => ['first_name' => 'A', 'last_name' => 'B', 'line1' => '1', 'city' => 'Mumbai', 'postal_code' => '400001', 'country_iso2' => 'IN'],
            'placed_at' => now(),
            'paid_at' => now(),
        ]);

        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'courier_id' => $courier->id,
            'status' => Shipment::STATUS_DRAFT,
            'booking_confirmed' => false,
            'created_by_admin_id' => $admin->id,
        ]);

        Http::fake(function (\Illuminate\Http\Client\Request $request) {
            $this->assertStringContainsString('/shipments', $request->url());

            static $calls = 0;
            $calls++;

            if ($calls === 1) {
                return Http::response([
                    'booking_confirmed' => false,
                    'message' => 'rejected',
                ], 200);
            }

            return Http::response([
                'booking_confirmed' => true,
                'provider_shipment_id' => 'PROV-55',
                'tracking_number' => 'AWB-55',
                'label_url' => 'https://courier.test/labels/AWB-55.pdf',
            ], 200);
        });

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.shipments.index', $order))
            ->post(route('admin.orders.shipments.book', [$order, $shipment]))
            ->assertRedirect(route('admin.orders.shipments.index', $order))
            ->assertSessionHasErrors('booking');

        $shipment->refresh();
        $this->assertFalse($shipment->booking_confirmed);
        $this->assertNull($shipment->label_url);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.shipments.index', $order))
            ->post(route('admin.orders.shipments.book', [$order, $shipment]))
            ->assertRedirect(route('admin.orders.shipments.index', $order))
            ->assertSessionHasNoErrors();

        $shipment->refresh();
        $this->assertTrue($shipment->booking_confirmed);
        $this->assertSame('AWB-55', $shipment->tracking_number);
        $this->assertSame('https://courier.test/labels/AWB-55.pdf', $shipment->label_url);
        $this->assertSame(Shipment::STATUS_LABELLED, $shipment->status);
    }
}
