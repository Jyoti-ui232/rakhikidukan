<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockLedgerEntry;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryService;
use App\Services\Payments\PaymentService;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\CommerceSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'inventory-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_default_warehouse_stock_in_adjust_out_and_negative_blocked(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-in'), [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'qty' => 10,
                'unit_cost' => '25.50',
                'reason' => 'Opening stock',
            ])
            ->assertRedirect();

        $balance = InventoryBalance::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(10, $balance->qty_on_hand);
        $this->assertSame(10, $balance->availableQty());
        $this->assertEquals('25.50', $balance->avg_unit_cost);
        $this->assertDatabaseHas('stock_ledger', [
            'product_id' => $product->id,
            'type' => 'in',
            'qty_change' => 10,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.adjust'), [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'qty_change' => -2,
                'reason' => 'Damaged packing',
            ])
            ->assertRedirect();

        $balance->refresh();
        $this->assertSame(8, $balance->qty_on_hand);
        $this->assertDatabaseHas('stock_ledger', [
            'type' => 'adjustment',
            'qty_change' => -2,
            'reason' => 'Damaged packing',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'stock_adjust',
            'module' => 'inventory',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-out'), [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'qty' => 100,
                'reason' => 'Oversell attempt',
            ])
            ->assertSessionHasErrors('qty');

        $balance->refresh();
        $this->assertSame(8, $balance->qty_on_hand);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.inventory.low-stock'))
            ->assertOk();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.inventory.ledger'))
            ->assertOk()
            ->assertSee('Opening stock');
    }

    public function test_transfer_between_warehouses_and_variant_sku_stock(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $main = Warehouse::query()->where('is_default', true)->firstOrFail();
        $secondary = Warehouse::query()->create([
            'name' => 'Overflow',
            'code' => 'OVER',
            'is_default' => false,
            'is_active' => true,
        ]);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $inventory = app(InventoryService::class);
        $variant = $inventory->resolveVariant($product);
        $inventory->stockIn($product, 5, ['reason' => 'Seed', 'unit_cost' => 10], $variant->id, $main);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.transfer'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'from_warehouse_id' => $main->id,
                'to_warehouse_id' => $secondary->id,
                'qty' => 2,
                'reason' => 'Rebalance',
            ])
            ->assertRedirect();

        $this->assertSame(3, InventoryBalance::query()->where('warehouse_id', $main->id)->where('variant_id', $variant->id)->value('qty_on_hand'));
        $this->assertSame(2, InventoryBalance::query()->where('warehouse_id', $secondary->id)->where('variant_id', $variant->id)->value('qty_on_hand'));
        $this->assertDatabaseHas('stock_ledger', ['type' => 'transfer_out', 'qty_change' => -2]);
        $this->assertDatabaseHas('stock_ledger', ['type' => 'transfer_in', 'qty_change' => 2]);
    }

    public function test_checkout_reserves_and_payment_commits_sale(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $inventory = app(InventoryService::class);
        $variant = $inventory->resolveVariant($product);
        $inventory->stockIn($product, 5, ['reason' => 'Seed', 'unit_cost' => 12], $variant->id);

        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();
        $expectedTotal = number_format($unit * 2, 2, '.', '');

        $this->withSession([
            'storefront.country_iso2' => 'IN',
            'storefront.currency_code' => 'INR',
        ])->post(route('cart.store', $product), ['qty' => 2])->assertRedirect(route('cart'));

        $response = $this->post(route('checkout.store'), [
            'email' => 'buyer@example.com',
            'shipping_first_name' => 'Asha',
            'shipping_last_name' => 'Sharma',
            'shipping_phone' => '9999999999',
            'shipping_line1' => '12 Test Street',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'MH',
            'shipping_postal_code' => '400001',
            'shipping_country_iso2' => 'IN',
            'billing_same_as_shipping' => 1,
            'shipping_method' => 'standard',
            'payment_method' => 'razorpay',
            'expected_grand_total' => $expectedTotal,
            'accept_terms' => 1,
        ]);

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order, 'Checkout did not create an order. Session errors: '.json_encode(session('errors')));
        $response->assertRedirect();

        $balance = InventoryBalance::query()->where('variant_id', $variant->id)->firstOrFail();
        $this->assertSame(5, $balance->qty_on_hand);
        $this->assertSame(2, $balance->qty_reserved);
        $this->assertSame(3, $balance->availableQty());

        app(PaymentService::class)->commitReservedInventory($order);

        $balance->refresh();
        $this->assertSame(3, $balance->qty_on_hand);
        $this->assertSame(0, $balance->qty_reserved);
        $this->assertDatabaseHas('stock_ledger', [
            'type' => 'sale',
            'product_id' => $product->id,
            'qty_change' => -2,
        ]);

        $product->refresh();
        $this->assertSame(3, $product->stock_qty);
    }

    public function test_cart_blocks_when_available_stock_insufficient(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $inventory = app(InventoryService::class);
        $variant = $inventory->resolveVariant($product);
        $inventory->stockIn($product, 1, ['reason' => 'Seed'], $variant->id);
        $inventory->reserve($product, 1, ['reason' => 'Hold'], $variant->id);

        $this->from(route('products.show', $product))
            ->post(route('cart.store', $product), ['qty' => 1])
            ->assertSessionHasErrors('qty');
    }
}
