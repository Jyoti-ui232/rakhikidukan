<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReceipt;
use App\Models\StockLedgerEntry;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryService;
use App\Services\Purchasing\PurchaseService;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPurchasingTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'purchasing-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_supplier_crud_and_po_receive_adds_stock_only_on_receive(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.suppliers.store'), [
                'name' => 'Festival Threads Co',
                'code' => 'FTC',
                'email' => 'buyer@festival-threads.test',
                'is_active' => '1',
                'country_iso2' => 'IN',
            ])
            ->assertRedirect();

        $supplier = Supplier::query()->where('code', 'FTC')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.purchases.store'), [
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'currency_code' => 'INR',
                'notes' => 'Seasonal restock',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'qty_ordered' => 10,
                        'unit_cost' => '40.00',
                    ],
                ],
            ])
            ->assertRedirect();

        $purchase = Purchase::query()->latest('id')->firstOrFail();
        $this->assertSame(Purchase::STATUS_DRAFT, $purchase->status);
        $this->assertSame(0, InventoryBalance::query()->where('product_id', $product->id)->count());
        $this->assertSame(0, StockLedgerEntry::query()->where('type', 'purchase')->count());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.purchases.mark-ordered', $purchase))
            ->assertRedirect();

        $purchase->refresh();
        $this->assertSame(Purchase::STATUS_ORDERED, $purchase->status);
        $this->assertSame(0, InventoryBalance::query()->where('product_id', $product->id)->sum('qty_on_hand'));

        $item = $purchase->items()->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.purchases.receive.store', $purchase), [
                'idempotency_key' => 'recv-batch-1',
                'notes' => 'First truck',
                'items' => [
                    ['purchase_item_id' => $item->id, 'qty' => 4],
                ],
            ])
            ->assertRedirect();

        $balance = InventoryBalance::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(4, $balance->qty_on_hand);
        $this->assertEquals('40.00', $balance->avg_unit_cost);
        $this->assertDatabaseHas('stock_ledger', [
            'type' => 'purchase',
            'product_id' => $product->id,
            'qty_change' => 4,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'received',
            'module' => 'purchases',
        ]);

        $purchase->refresh();
        $this->assertSame(Purchase::STATUS_PARTIAL, $purchase->status);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.purchases.receive.store', $purchase), [
                'idempotency_key' => 'recv-batch-2',
                'items' => [
                    ['purchase_item_id' => $item->id, 'qty' => 6],
                ],
            ])
            ->assertRedirect();

        $balance->refresh();
        $this->assertSame(10, $balance->qty_on_hand);
        $purchase->refresh();
        $this->assertSame(Purchase::STATUS_RECEIVED, $purchase->status);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.purchases.show', $purchase))
            ->post(route('admin.purchases.receive.store', $purchase), [
                'idempotency_key' => 'recv-batch-3',
                'items' => [
                    ['purchase_item_id' => $item->id, 'qty' => 1],
                ],
            ])
            ->assertSessionHasErrors();
    }

    public function test_duplicate_receive_idempotency_does_not_double_stock(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $supplier = Supplier::query()->create([
            'name' => 'Idem Supplier',
            'code' => 'IDEM',
            'is_active' => true,
        ]);

        $service = app(PurchaseService::class);
        $purchase = $service->createDraft(
            [
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
            ],
            [
                [
                    'product_id' => $product->id,
                    'qty_ordered' => 5,
                    'unit_cost' => '15.00',
                ],
            ],
            $admin,
        );
        $service->markOrdered($purchase);
        $item = $purchase->items()->firstOrFail();

        $first = $service->receive($purchase, [$item->id => 3], $admin, null, 'same-key');
        $second = $service->receive($purchase->fresh(), [$item->id => 3], $admin, null, 'same-key');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, PurchaseReceipt::query()->count());
        $this->assertSame(3, (int) InventoryBalance::query()->where('product_id', $product->id)->value('qty_on_hand'));
        $this->assertSame(1, StockLedgerEntry::query()->where('type', 'purchase')->count());
    }

    public function test_purchase_reports_and_supplier_history_pages(): void
    {
        $admin = $this->actingSuperAdmin();
        $supplier = Supplier::query()->create([
            'name' => 'Report Supplier',
            'code' => 'REP',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('Report Supplier');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.purchases.reports'))
            ->assertOk()
            ->assertSee('Inventory value');

        $valuation = app(PurchaseService::class)->inventoryValuation();
        $this->assertArrayHasKey('value', $valuation);
        $this->assertArrayHasKey('units', $valuation);
    }

    public function test_creating_po_does_not_call_stock_in_without_receive(): void
    {
        $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $supplier = Supplier::query()->create(['name' => 'No Stock Yet', 'is_active' => true]);

        app(PurchaseService::class)->createDraft(
            ['supplier_id' => $supplier->id, 'warehouse_id' => $warehouse->id],
            [['product_id' => $product->id, 'qty_ordered' => 8, 'unit_cost' => '9.00']],
        );

        $this->assertSame(0, app(InventoryService::class)->tablesReady()
            ? InventoryBalance::query()->where('product_id', $product->id)->count()
            : 0);
        $this->assertDatabaseMissing('stock_ledger', ['type' => 'purchase']);
    }
}
