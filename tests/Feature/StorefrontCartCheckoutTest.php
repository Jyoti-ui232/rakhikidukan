<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\TaxRate;
use App\Models\User;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\CommerceSeeder;
use Database\Seeders\InternationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);
    }

    public function test_guest_can_add_update_and_remove_cart_items(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->from(route('products.show', $product))
            ->post(route('cart.store', $product), ['qty' => 2])
            ->assertRedirect(route('cart'));

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Pearl Thread Designer Rakhi')
            ->assertSee('Proceed to checkout')
            ->assertSee('Shipping (rate not configured');

        $itemId = \App\Models\CartItem::query()->firstOrFail()->id;

        $this->from(route('cart'))
            ->patch(route('cart.items.update', $itemId), ['qty' => 1])
            ->assertRedirect(route('cart'));

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'qty' => 1,
        ]);

        $this->from(route('cart'))
            ->delete(route('cart.items.destroy', $itemId))
            ->assertRedirect(route('cart'));

        $this->assertDatabaseMissing('cart_items', ['id' => $itemId]);
    }

    public function test_currency_change_keeps_the_cart(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->post(route('cart.store', $product), ['qty' => 1])->assertRedirect();

        $itemId = \App\Models\CartItem::query()->firstOrFail()->id;

        $this->from(route('cart'))
            ->post(route('storefront.context.update'), [
                'country' => 'IN',
                'currency' => 'USD',
            ])
            ->assertRedirect(route('cart'));

        $this->assertSame('IN', session('storefront.country_iso2'));
        $this->assertSame('USD', session('storefront.currency_code'));
        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'qty' => 1,
        ]);

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Pearl Thread Designer Rakhi');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('USD');
    }

    public function test_stock_validation_blocks_oversell(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $product->update(['stock_qty' => 1]);

        $this->from(route('products.show', $product))
            ->post(route('cart.store', $product), ['qty' => 2])
            ->assertSessionHasErrors('qty');
    }

    public function test_unavailable_destination_cannot_add_to_cart(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $australia = \App\Models\Country::query()->where('iso2', 'AU')->firstOrFail();

        \App\Models\ProductCountryAvailability::query()->updateOrCreate(
            ['product_id' => $product->id, 'country_id' => $australia->id],
            ['is_available' => false]
        );

        $this->withSession([
            'storefront.country_iso2' => 'AU',
            'storefront.currency_code' => 'AUD',
        ])->from(route('products.show', $product))
            ->post(route('cart.store', $product), ['qty' => 1])
            ->assertSessionHasErrors('product');
    }

    public function test_coupon_stub_rejects_unknown_codes_and_applies_seeded_coupon(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->post(route('cart.store', $product), ['qty' => 1])->assertRedirect(route('cart'));

        $invalidCoupon = $this->from(route('cart'))
            ->post(route('cart.coupon.apply'), ['code' => 'NOPE']);

        $invalidCoupon->assertRedirect(route('cart'));
        $invalidCoupon->assertSessionHasErrors('code');

        Coupon::query()->create([
            'code' => 'RAKHI10',
            'type' => 'fixed',
            'value' => 10,
            'min_order' => 0,
            'is_active' => true,
        ]);

        $this->from(route('cart'))
            ->post(route('cart.coupon.apply'), ['code' => 'RAKHI10'])
            ->assertRedirect(route('cart'));

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('RAKHI10');
    }

    public function test_guest_checkout_creates_order_with_price_snapshots_and_placeholder_fees(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();

        $this->withSession([
            'storefront.country_iso2' => 'IN',
            'storefront.currency_code' => 'INR',
        ])->post(route('cart.store', $product), ['qty' => 2, 'gift_wrap' => 1])
            ->assertRedirect(route('cart'));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Checkout')
            ->assertSee('Place order')
            ->assertSee('0.00 until admin rates are set');

        $expectedTotal = number_format($unit * 2, 2, '.', '');

        $response = $this->post(route('checkout.store'), [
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
            'expected_grand_total' => $expectedTotal,
            'idempotency_key' => 'test-idem-001',
            'accept_terms' => 1,
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('checkout.confirmation', $order));

        $this->assertSame('IN', $order->country_iso2);
        $this->assertSame('INR', $order->currency_code);
        $this->assertSame($expectedTotal, number_format((float) $order->subtotal, 2, '.', ''));
        $this->assertSame('0.00', number_format((float) $order->shipping, 2, '.', ''));
        $this->assertSame('0.00', number_format((float) $order->tax, 2, '.', ''));
        $this->assertSame('placeholder_zero', $order->shipping_source);
        $this->assertSame('placeholder_zero', $order->tax_source);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('cart_items', 0);

        $this->get(route('checkout.confirmation', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Pearl Thread Designer Rakhi');
    }

    public function test_server_rejects_tampered_grand_total(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->post(route('cart.store', $product), ['qty' => 1]);

        $this->from(route('checkout'))
            ->post(route('checkout.store'), [
                'email' => 'guest@example.com',
                'shipping_first_name' => 'Asha',
                'shipping_last_name' => 'Sharma',
                'shipping_phone' => '9999999999',
                'shipping_line1' => '12 Festival Road',
                'shipping_city' => 'Jaipur',
                'shipping_postal_code' => '302001',
                'shipping_country_iso2' => 'IN',
                'billing_same_as_shipping' => 1,
                'payment_method' => 'cod',
                'expected_grand_total' => '1.00',
                'accept_terms' => 1,
            ])
            ->assertSessionHasErrors('grand_total');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_shipping_and_tax_rates_are_used_when_configured(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $india = \App\Models\Country::query()->where('iso2', 'IN')->firstOrFail();
        $method = ShippingMethod::query()->where('code', 'standard')->firstOrFail();

        ShippingRate::query()->create([
            'shipping_method_id' => $method->id,
            'country_id' => $india->id,
            'price' => 49.00,
            'is_active' => true,
        ]);

        TaxRate::query()->create([
            'country_id' => $india->id,
            'name' => 'GST',
            'rate_percent' => 5,
            'is_active' => true,
        ]);

        $this->post(route('cart.store', $product), ['qty' => 1]);

        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();
        $tax = round($unit * 0.05, 2);
        $expected = number_format($unit + 49 + $tax, 2, '.', '');

        $this->post(route('checkout.store'), [
            'email' => 'guest@example.com',
            'shipping_first_name' => 'Asha',
            'shipping_last_name' => 'Sharma',
            'shipping_phone' => '9999999999',
            'shipping_line1' => '12 Festival Road',
            'shipping_city' => 'Jaipur',
            'shipping_postal_code' => '302001',
            'shipping_country_iso2' => 'IN',
            'billing_same_as_shipping' => 1,
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'expected_grand_total' => $expected,
            'accept_terms' => 1,
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('shipping_rates', $order->shipping_source);
        $this->assertSame('tax_rates', $order->tax_source);
        $this->assertSame('49.00', number_format((float) $order->shipping, 2, '.', ''));
        $this->assertSame(number_format($tax, 2, '.', ''), number_format((float) $order->tax, 2, '.', ''));
    }

    public function test_logged_in_user_cart_persists_and_checkout_links_user(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
        $product = Product::query()->where('slug', 'kundan-classic-rakhi')->firstOrFail();

        $this->actingAs($user)
            ->post(route('cart.store', $product), ['qty' => 1])
            ->assertRedirect(route('cart'));

        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);

        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();

        $this->actingAs($user)
            ->post(route('checkout.store'), [
                'email' => $user->email,
                'shipping_first_name' => 'Ravi',
                'shipping_last_name' => 'Kumar',
                'shipping_phone' => '8888888888',
                'shipping_line1' => '44 Market Lane',
                'shipping_city' => 'Delhi',
                'shipping_postal_code' => '110001',
                'shipping_country_iso2' => 'IN',
                'billing_same_as_shipping' => 1,
                'payment_method' => 'cod',
                'expected_grand_total' => number_format($unit, 2, '.', ''),
                'accept_terms' => 1,
                'save_shipping_address' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'currency_code' => 'INR',
        ]);
        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'type' => 'shipping',
            'city' => 'Delhi',
        ]);
    }

    public function test_product_detail_shows_add_to_cart(): void
    {
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Add to cart');
    }
}
