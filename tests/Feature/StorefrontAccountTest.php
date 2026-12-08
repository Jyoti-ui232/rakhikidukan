<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\CommerceSeeder;
use Database\Seeders\InternationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);
    }

    public function test_verified_user_can_update_profile_and_manage_addresses(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@example.com',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('My Account')
            ->assertSee('Orders');

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => 'Buyer Updated',
                'email' => 'buyer@example.com',
                'phone' => '9000000001',
            ])
            ->assertRedirect(route('account.profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Buyer Updated',
            'phone' => '9000000001',
        ]);

        $this->actingAs($user)
            ->post(route('account.addresses.store'), [
                'type' => 'shipping',
                'first_name' => 'Buyer',
                'last_name' => 'Updated',
                'phone' => '9000000001',
                'line1' => '11 Temple Street',
                'city' => 'Mumbai',
                'state' => 'MH',
                'postal_code' => '400001',
                'country_iso2' => 'IN',
                'is_default' => 1,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'city' => 'Mumbai',
            'is_default' => 1,
        ]);

        $address = Address::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->delete(route('account.addresses.destroy', $address))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_user_can_view_own_order_history_and_tracking(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
        $other = User::factory()->create([
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();

        $this->actingAs($user)
            ->post(route('cart.store', $product), ['qty' => 1])
            ->assertRedirect(route('cart'));

        $this->actingAs($user)
            ->post(route('checkout.store'), [
                'email' => $user->email,
                'shipping_first_name' => 'Asha',
                'shipping_last_name' => 'Sharma',
                'shipping_phone' => '9999999999',
                'shipping_line1' => '12 Festival Road',
                'shipping_city' => 'Jaipur',
                'shipping_postal_code' => '302001',
                'shipping_country_iso2' => 'IN',
                'billing_same_as_shipping' => 1,
                'payment_method' => 'cod',
                'expected_grand_total' => number_format($unit, 2, '.', ''),
                'accept_terms' => 1,
            ])
            ->assertRedirect();

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($user)
            ->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee('Tracking')
            ->assertSee('Order placed')
            ->assertSee('Pearl Thread Designer Rakhi');

        $this->actingAs($other)
            ->get(route('account.orders.show', $order))
            ->assertNotFound();
    }
}
