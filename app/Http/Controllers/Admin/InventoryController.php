<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustInventoryRequest;
use App\Http\Requests\Admin\StockMovementRequest;
use App\Http\Requests\Admin\TransferInventoryRequest;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\StockLedgerEntry;
use App\Models\Warehouse;
use App\Services\Admin\ActivityLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $warehouse = $this->resolveWarehouse($request);

        $balances = InventoryBalance::query()
            ->with(['product:id,name,sku,slug', 'variant:id,product_id,name,sku', 'warehouse:id,name'])
            ->where('warehouse_id', $warehouse->id)
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->whereHas('product', function ($products) use ($term): void {
                        $products->where('name', 'like', $term)->orWhere('sku', 'like', $term);
                    })->orWhereHas('variant', function ($variants) use ($term): void {
                        $variants->where('name', 'like', $term)->orWhere('sku', 'like', $term);
                    });
                });
            })
            ->when($request->boolean('low_only'), fn ($query) => $query->lowStock())
            ->orderBy('product_id')
            ->paginate(25)
            ->withQueryString();

        $warehouses = Warehouse::query()->active()->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.inventory.index', compact('balances', 'warehouse', 'warehouses'));
    }

    public function lowStock(Request $request): View
    {
        $warehouse = $this->resolveWarehouse($request);

        $balances = InventoryBalance::query()
            ->with(['product:id,name,sku', 'variant:id,name,sku', 'warehouse:id,name'])
            ->where('warehouse_id', $warehouse->id)
            ->lowStock()
            ->orderByRaw('(qty_on_hand - qty_reserved) asc')
            ->paginate(50)
            ->withQueryString();

        $warehouses = Warehouse::query()->active()->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.inventory.low-stock', compact('balances', 'warehouse', 'warehouses'));
    }

    public function ledger(Request $request): View
    {
        $entries = StockLedgerEntry::query()
            ->with([
                'product:id,name,sku',
                'variant:id,name,sku',
                'warehouse:id,name',
                'admin:id,name',
            ])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->integer('product_id')))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->integer('warehouse_id')))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        $warehouses = Warehouse::query()->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.inventory.ledger', compact('entries', 'warehouses'));
    }

    public function createMovement(Request $request): View
    {
        $type = in_array($request->string('type')->toString(), ['in', 'out', 'adjust', 'transfer'], true)
            ? $request->string('type')->toString()
            : 'in';

        return view('admin.inventory.movement', [
            'type' => $type,
            'products' => Product::query()->orderBy('name')->limit(500)->get(['id', 'name', 'sku']),
            'warehouses' => Warehouse::query()->active()->orderByDesc('is_default')->orderBy('name')->get(),
            'defaultWarehouse' => $this->inventory->defaultWarehouse(),
        ]);
    }

    public function storeIn(StockMovementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail($data['product_id']);
        $warehouse = Warehouse::query()->findOrFail($data['warehouse_id']);
        $admin = $request->user('admin');

        $balance = $this->inventory->stockIn(
            $product,
            (int) $data['qty'],
            [
                'reason' => $data['reason'] ?? 'Stock in',
                'notes' => $data['notes'] ?? null,
                'unit_cost' => $data['unit_cost'] ?? null,
                'admin' => $admin,
            ],
            isset($data['variant_id']) ? (int) $data['variant_id'] : null,
            $warehouse,
        );

        $this->logger->log('stock_in', 'inventory', $balance, [
            'product_id' => $product->id,
            'variant_id' => $balance->variant_id,
            'qty' => (int) $data['qty'],
            'warehouse_id' => $warehouse->id,
        ], $admin);

        return redirect()
            ->route('admin.inventory.index', ['warehouse_id' => $warehouse->id])
            ->with('status', 'Stock received.');
    }

    public function storeOut(StockMovementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail($data['product_id']);
        $warehouse = Warehouse::query()->findOrFail($data['warehouse_id']);
        $admin = $request->user('admin');

        $balance = $this->inventory->stockOut(
            $product,
            (int) $data['qty'],
            [
                'reason' => $data['reason'] ?? 'Stock out',
                'notes' => $data['notes'] ?? null,
                'admin' => $admin,
            ],
            isset($data['variant_id']) ? (int) $data['variant_id'] : null,
            $warehouse,
        );

        $this->logger->log('stock_out', 'inventory', $balance, [
            'product_id' => $product->id,
            'variant_id' => $balance->variant_id,
            'qty' => (int) $data['qty'],
            'warehouse_id' => $warehouse->id,
        ], $admin);

        return redirect()
            ->route('admin.inventory.index', ['warehouse_id' => $warehouse->id])
            ->with('status', 'Stock issued.');
    }

    public function storeAdjust(AdjustInventoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail($data['product_id']);
        $warehouse = Warehouse::query()->findOrFail($data['warehouse_id']);
        $admin = $request->user('admin');

        $balance = $this->inventory->adjust(
            $product,
            (int) $data['qty_change'],
            [
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'admin' => $admin,
            ],
            isset($data['variant_id']) ? (int) $data['variant_id'] : null,
            $warehouse,
        );

        $this->logger->log('stock_adjust', 'inventory', $balance, [
            'product_id' => $product->id,
            'variant_id' => $balance->variant_id,
            'qty_change' => (int) $data['qty_change'],
            'reason' => $data['reason'],
            'warehouse_id' => $warehouse->id,
        ], $admin);

        return redirect()
            ->route('admin.inventory.index', ['warehouse_id' => $warehouse->id])
            ->with('status', 'Stock adjusted.');
    }

    public function storeTransfer(TransferInventoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail($data['product_id']);
        $from = Warehouse::query()->findOrFail($data['from_warehouse_id']);
        $to = Warehouse::query()->findOrFail($data['to_warehouse_id']);
        $admin = $request->user('admin');

        $this->inventory->transfer(
            $product,
            (int) $data['qty'],
            $from,
            $to,
            [
                'reason' => $data['reason'] ?? 'Transfer',
                'notes' => $data['notes'] ?? null,
                'admin' => $admin,
            ],
            isset($data['variant_id']) ? (int) $data['variant_id'] : null,
        );

        $this->logger->log('stock_transfer', 'inventory', $product, [
            'product_id' => $product->id,
            'variant_id' => $data['variant_id'] ?? null,
            'qty' => (int) $data['qty'],
            'from_warehouse_id' => $from->id,
            'to_warehouse_id' => $to->id,
        ], $admin);

        return redirect()
            ->route('admin.inventory.index', ['warehouse_id' => $to->id])
            ->with('status', 'Stock transferred.');
    }

    public function updateThreshold(Request $request, InventoryBalance $balance): RedirectResponse
    {
        $validated = $request->validate([
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $balance->update(['low_stock_threshold' => (int) $validated['low_stock_threshold']]);

        $this->logger->log('threshold_update', 'inventory', $balance, [
            'low_stock_threshold' => (int) $validated['low_stock_threshold'],
        ], $request->user('admin'));

        return back()->with('status', 'Low-stock threshold updated.');
    }

    private function resolveWarehouse(Request $request): Warehouse
    {
        if ($request->filled('warehouse_id')) {
            return Warehouse::query()->findOrFail($request->integer('warehouse_id'));
        }

        return $this->inventory->defaultWarehouse();
    }
}
