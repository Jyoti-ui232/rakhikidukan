<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\OrderRefund;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockLedgerEntry;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryService;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'orders-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(array $overrides = []): Order
    {
        $user = User::factory()->create([
            'email' => 'buyer-order-'.uniqid().'@example.com',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $order = Order::query()->create(array_merge([
            'order_number' => 'RKD-TEST-'.uniqid(),
            'user_id' => $user->id,
            'guest_email' => $user->email,
            'status' => 'placed',
            'payment_status' => 'awaiting_payment',
            'payment_method' => 'razorpay',
            'country_id' => null,
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'exchange_rate_used' => null,
            'subtotal' => '299.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '299.00',
            'refunded_total' => '0.00',
            'billing_snapshot' => [
                'first_name' => 'Buyer',
                'last_name' => 'One',
                'line1' => '1 Test Street',
                'city' => 'Mumbai',
                'postal_code' => '400001',
                'country_iso2' => 'IN',
                'email' => $user->email,
            ],
            'shipping_snapshot' => [
                'first_name' => 'Buyer',
                'last_name' => 'One',
                'line1' => '1 Test Street',
                'city' => 'Mumbai',
                'postal_code' => '400001',
                'country_iso2' => 'IN',
                'phone' => '9000000001',
            ],
            'placed_at' => now(),
        ], $overrides));

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => null,
            'name' => $product->name,
            'sku' => $product->sku,
            'qty' => 2,
            'unit_price' => '149.50',
            'tax' => '0.00',
            'discount' => '0.00',
            'total' => '299.00',
            'gift_wrap' => false,
        ]);

        return $order->fresh(['items']);
    }

    public function test_admin_can_list_filter_view_invoice_and_transition_order(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $order = $this->makeOrder(['status' => 'paid', 'payment_status' => 'paid', 'paid_at' => now()]);
        $order->load('user');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['q' => $order->order_number, 'status' => 'paid']))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($order->user->email);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Line items (snapshots)')
            ->assertSee($order->shipping_snapshot['line1']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee('Invoice / tax receipt')
            ->assertSee($order->order_number);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.status', $order), [
                'status' => 'processing',
                'note' => 'Picking started',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('processing', $order->status);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.status', $order), [
                'status' => 'shipped',
                'tracking_number' => 'TRACK123',
                'tracking_courier' => 'DemoCourier',
                'tracking_url' => 'https://example.test/track/TRACK123',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('TRACK123', $order->tracking_number);

        $this->actingAs($order->user, 'web')
            ->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee('TRACK123')
            ->assertSee('DemoCourier');
    }

    public function test_cancel_releases_reserved_stock(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $inventory = app(InventoryService::class);
        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        $variant = $inventory->resolveVariant($product);
        $inventory->ensureBalance($product, $variant->id, $warehouse, 10);

        $order = $this->makeOrder([
            'status' => 'placed',
            'payment_status' => 'awaiting_payment',
            'payment_method' => 'razorpay',
        ]);
        $order->items()->first()->update(['variant_id' => $variant->id]);

        $inventory->reserve($product, 2, [
            'reason' => 'Order '.$order->order_number,
            'reference' => $order,
        ], $variant->id, $warehouse);

        $balance = InventoryBalance::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('variant_id', $variant->id)
            ->firstOrFail();
        $this->assertSame(2, (int) $balance->qty_reserved);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.cancel', $order), [
                'reason' => 'Customer requested cancel',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertNotNull($order->cancelled_at);

        $balance->refresh();
        $this->assertSame(0, (int) $balance->qty_reserved);
        $this->assertSame(10, (int) $balance->qty_on_hand);
        $this->assertTrue(
            StockLedgerEntry::query()
                ->where('reference_id', $order->id)
                ->where('type', 'release')
                ->exists()
        );
    }

    public function test_cancel_restocks_committed_cod_sale(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $inventory = app(InventoryService::class);
        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        $variant = $inventory->resolveVariant($product);
        $inventory->ensureBalance($product, $variant->id, $warehouse, 8);

        $order = $this->makeOrder([
            'status' => 'processing',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);
        $order->items()->first()->update(['variant_id' => $variant->id]);

        $inventory->commitSale($product, 2, [
            'reason' => 'Order '.$order->order_number,
            'reference' => $order,
        ], $variant->id, $warehouse);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.cancel', $order), [
                'reason' => 'Out of stock after COD',
            ])
            ->assertRedirect();

        $balance = InventoryBalance::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('variant_id', $variant->id)
            ->firstOrFail();

        $this->assertSame(8, (int) $balance->qty_on_hand);
        $this->assertTrue(
            StockLedgerEntry::query()
                ->where('reference_id', $order->id)
                ->where('type', 'cancel')
                ->exists()
        );
    }

    public function test_refund_notes_and_payment_status(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $order = $this->makeOrder([
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'paid_at' => now(),
            'grand_total' => '299.00',
        ]);

        Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => 'razorpay',
            'amount' => '299.00',
            'currency' => 'INR',
            'status' => 'paid',
            'gateway_payment_id' => 'pay_test_1',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.refunds.store', $order), [
                'amount' => '100.00',
                'reason' => 'Partial return',
                'method' => 'manual',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('partially_refunded', $order->payment_status);
        $this->assertSame('100.00', (string) $order->refunded_total);
        $this->assertSame(1, OrderRefund::query()->where('order_id', $order->id)->count());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.notes.store', $order), [
                'body' => 'Called customer about refund',
                'is_customer_visible' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('order_notes', [
            'order_id' => $order->id,
            'body' => 'Called customer about refund',
            'is_customer_visible' => 1,
        ]);

        $this->actingAs($order->user()->first(), 'web')
            ->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee('Called customer about refund');

        $awaiting = $this->makeOrder([
            'order_number' => 'RKD-TEST-PAY-'.uniqid(),
            'status' => 'placed',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.payment-status', $awaiting), [
                'payment_status' => 'paid',
                'note' => 'COD collected',
            ])
            ->assertRedirect();

        $awaiting->refresh();
        $this->assertSame('paid', $awaiting->payment_status);
        $this->assertSame('paid', $awaiting->status);
        $this->assertNotNull($awaiting->paid_at);
    }

    public function test_order_manager_role_can_view_but_content_manager_cannot(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $order = $this->makeOrder();

        $orderManager = Admin::factory()->create(['email' => 'om@example.com']);
        $orderManager->assignRole('Order Manager');

        $this->actingAs($orderManager, 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk();

        $content = Admin::factory()->create(['email' => 'cm@example.com']);
        $content->assignRole('Content Manager');

        $this->actingAs($content, 'admin')
            ->get(route('admin.orders.index'))
            ->assertForbidden();
    }
}
