<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReceivePurchaseRequest;
use App\Http\Requests\Admin\StorePurchaseRequest;
use App\Http\Requests\Admin\UpdatePurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Admin\ActivityLogger;
use App\Services\Inventory\InventoryService;
use App\Services\Purchasing\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(
        private readonly PurchaseService $purchases,
        private readonly InventoryService $inventory,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $purchases = Purchase::query()
            ->with(['supplier:id,name', 'warehouse:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('po_number', 'like', $term)
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $term));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $suppliers = Supplier::query()->orderBy('name')->get(['id', 'name']);
        $valuation = $this->purchases->inventoryValuation();

        return view('admin.purchases.index', compact('purchases', 'suppliers', 'valuation'));
    }

    public function create(): View
    {
        return view('admin.purchases.create', $this->formData());
    }

    public function store(StorePurchaseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $admin = $request->user('admin');

        $purchase = $this->purchases->createDraft(
            [
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'currency_code' => $data['currency_code'] ?? 'INR',
                'notes' => $data['notes'] ?? null,
            ],
            $data['items'],
            $admin,
        );

        $this->logger->log('created', 'purchases', $purchase, [
            'po_number' => $purchase->po_number,
            'supplier_id' => $purchase->supplier_id,
        ], $admin);

        return redirect()
            ->route('admin.purchases.show', $purchase)
            ->with('status', 'Draft purchase order created. Stock is not added until you receive.');
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load([
            'supplier',
            'warehouse',
            'items.product:id,name,sku',
            'items.variant:id,name,sku',
            'receipts.items',
            'createdByAdmin:id,name',
        ]);

        return view('admin.purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase): View
    {
        abort_unless($purchase->status === Purchase::STATUS_DRAFT, 404);

        $purchase->load(['items']);

        return view('admin.purchases.edit', array_merge($this->formData(), [
            'purchase' => $purchase,
        ]));
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validated();

        $purchase = $this->purchases->updateDraft(
            $purchase,
            [
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'currency_code' => $data['currency_code'] ?? 'INR',
                'notes' => $data['notes'] ?? null,
            ],
            $data['items'],
        );

        $this->logger->log('updated', 'purchases', $purchase, [
            'po_number' => $purchase->po_number,
        ], $request->user('admin'));

        return redirect()
            ->route('admin.purchases.show', $purchase)
            ->with('status', 'Draft purchase order updated.');
    }

    public function markOrdered(Purchase $purchase, Request $request): RedirectResponse
    {
        $purchase = $this->purchases->markOrdered($purchase);

        $this->logger->log('ordered', 'purchases', $purchase, [
            'po_number' => $purchase->po_number,
        ], $request->user('admin'));

        return back()->with('status', 'Purchase order marked as ordered. Receive goods to add stock.');
    }

    public function receiveForm(Purchase $purchase): View
    {
        abort_unless($purchase->canReceive(), 404);
        $purchase->load(['items.product', 'items.variant', 'supplier', 'warehouse']);

        return view('admin.purchases.receive', compact('purchase'));
    }

    public function receive(ReceivePurchaseRequest $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validated();
        $qtys = [];
        foreach ($data['items'] as $row) {
            $qtys[(int) $row['purchase_item_id']] = (int) ($row['qty'] ?? 0);
        }

        $receipt = $this->purchases->receive(
            $purchase,
            $qtys,
            $request->user('admin'),
            $data['notes'] ?? null,
            $data['idempotency_key'] ?? null,
        );

        $this->logger->log('received', 'purchases', $purchase->fresh(), [
            'po_number' => $purchase->po_number,
            'receipt_number' => $receipt->receipt_number,
            'items' => $qtys,
        ], $request->user('admin'));

        return redirect()
            ->route('admin.purchases.show', $purchase->fresh())
            ->with('status', 'Receipt '.$receipt->receipt_number.' posted. Stock increased from this receive only.');
    }

    public function cancel(Purchase $purchase, Request $request): RedirectResponse
    {
        $purchase = $this->purchases->cancel($purchase);

        $this->logger->log('cancelled', 'purchases', $purchase, [
            'po_number' => $purchase->po_number,
        ], $request->user('admin'));

        return back()->with('status', 'Purchase order cancelled.');
    }

    public function reports(): View
    {
        $valuation = $this->purchases->inventoryValuation();
        $bySupplier = Purchase::query()
            ->selectRaw('supplier_id, COUNT(*) as po_count, SUM(grand_total) as spend')
            ->whereIn('status', [
                Purchase::STATUS_ORDERED,
                Purchase::STATUS_PARTIAL,
                Purchase::STATUS_RECEIVED,
            ])
            ->groupBy('supplier_id')
            ->with('supplier:id,name')
            ->orderByDesc('spend')
            ->limit(20)
            ->get();

        $recentReceipts = \App\Models\PurchaseReceipt::query()
            ->with(['purchase:id,po_number,supplier_id', 'purchase.supplier:id,name', 'admin:id,name'])
            ->latest('id')
            ->limit(25)
            ->get();

        return view('admin.purchases.reports', compact('valuation', 'bySupplier', 'recentReceipts'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'suppliers' => Supplier::query()->active()->orderBy('name')->get(),
            'warehouses' => Warehouse::query()->active()->orderByDesc('is_default')->orderBy('name')->get(),
            'products' => Product::query()->orderBy('name')->limit(500)->get(['id', 'name', 'sku']),
            'defaultWarehouse' => $this->inventory->defaultWarehouse(),
        ];
    }
}
