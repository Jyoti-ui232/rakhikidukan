<?php

namespace App\Services\Purchasing;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private readonly InventoryService $inventory,
    ) {}

    /**
     * @param  array<string, mixed>  $header
     * @param  list<array{product_id:int, variant_id?:int|null, qty_ordered:int, unit_cost:float|string}>  $lines
     */
    public function createDraft(array $header, array $lines, ?Admin $admin = null): Purchase
    {
        return DB::transaction(function () use ($header, $lines, $admin): Purchase {
            $purchase = Purchase::query()->create([
                'po_number' => $this->nextPoNumber(),
                'supplier_id' => $header['supplier_id'],
                'warehouse_id' => $header['warehouse_id'],
                'status' => Purchase::STATUS_DRAFT,
                'currency_code' => $header['currency_code'] ?? 'INR',
                'notes' => $header['notes'] ?? null,
                'created_by_admin_id' => $admin?->id,
                'subtotal' => '0.00',
                'tax_total' => '0.00',
                'grand_total' => '0.00',
            ]);

            $this->syncLines($purchase, $lines);
            $this->recalculateTotals($purchase);

            return $purchase->fresh(['items', 'supplier', 'warehouse']);
        });
    }

    /**
     * @param  list<array{product_id:int, variant_id?:int|null, qty_ordered:int, unit_cost:float|string}>  $lines
     */
    public function updateDraft(Purchase $purchase, array $header, array $lines): Purchase
    {
        if ($purchase->status !== Purchase::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Only draft purchase orders can be edited.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $header, $lines): Purchase {
            $purchase->update([
                'supplier_id' => $header['supplier_id'],
                'warehouse_id' => $header['warehouse_id'],
                'currency_code' => $header['currency_code'] ?? $purchase->currency_code,
                'notes' => $header['notes'] ?? null,
            ]);

            $purchase->items()->delete();
            $this->syncLines($purchase, $lines);
            $this->recalculateTotals($purchase);

            return $purchase->fresh(['items', 'supplier', 'warehouse']);
        });
    }

    public function markOrdered(Purchase $purchase): Purchase
    {
        if ($purchase->status !== Purchase::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Only draft POs can be marked ordered.',
            ]);
        }

        if ($purchase->items()->count() < 1) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one line before ordering.',
            ]);
        }

        $purchase->update([
            'status' => Purchase::STATUS_ORDERED,
            'ordered_at' => now(),
        ]);

        return $purchase->fresh(['items']);
    }

    public function cancel(Purchase $purchase): Purchase
    {
        if (in_array($purchase->status, [Purchase::STATUS_RECEIVED, Purchase::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'status' => 'This purchase order cannot be cancelled.',
            ]);
        }

        if ($purchase->items()->where('qty_received', '>', 0)->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Cancel is blocked after stock has been received. Complete or reverse receipts first.',
            ]);
        }

        $purchase->update([
            'status' => Purchase::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        return $purchase->fresh();
    }

    /**
     * Receive stock against a PO. Stock increases only here (never on create/order).
     *
     * @param  array<int, int>  $qtyByItemId  purchase_item_id => qty
     */
    public function receive(
        Purchase $purchase,
        array $qtyByItemId,
        ?Admin $admin = null,
        ?string $notes = null,
        ?string $idempotencyKey = null,
    ): PurchaseReceipt {
        return DB::transaction(function () use ($purchase, $qtyByItemId, $admin, $notes, $idempotencyKey): PurchaseReceipt {
            /** @var Purchase $locked */
            $locked = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $locked->load(['items.product', 'warehouse']);

            if ($idempotencyKey) {
                $existing = PurchaseReceipt::query()
                    ->where('purchase_id', $locked->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $existing->load('items');
                }
            }

            if (! $locked->canReceive()) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase order cannot accept more receipts (already complete, draft, or cancelled).',
                ]);
            }

            $lines = [];
            foreach ($qtyByItemId as $itemId => $qty) {
                $qty = (int) $qty;
                if ($qty < 1) {
                    continue;
                }

                /** @var PurchaseItem|null $item */
                $item = $locked->items->firstWhere('id', (int) $itemId);
                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => 'Unknown purchase line in receipt.',
                    ]);
                }

                if ($qty > $item->qtyRemaining()) {
                    throw ValidationException::withMessages([
                        'items.'.$item->id => 'Cannot receive more than remaining ordered qty ('.$item->qtyRemaining().').',
                    ]);
                }

                $lines[] = ['item' => $item, 'qty' => $qty];
            }

            if ($lines === []) {
                throw ValidationException::withMessages([
                    'items' => 'Enter at least one quantity to receive.',
                ]);
            }

            $receipt = PurchaseReceipt::query()->create([
                'purchase_id' => $locked->id,
                'receipt_number' => $this->nextReceiptNumber(),
                'idempotency_key' => $idempotencyKey,
                'admin_id' => $admin?->id,
                'received_at' => now(),
                'notes' => $notes,
            ]);

            $warehouse = Warehouse::query()->findOrFail($locked->warehouse_id);

            foreach ($lines as $line) {
                /** @var PurchaseItem $item */
                $item = $line['item'];
                $qty = $line['qty'];

                PurchaseReceiptItem::query()->create([
                    'purchase_receipt_id' => $receipt->id,
                    'purchase_item_id' => $item->id,
                    'qty_received' => $qty,
                    'unit_cost' => $item->unit_cost,
                ]);

                $item->qty_received += $qty;
                $item->save();

                // Stock only lands on receive.
                $this->inventory->stockIn(
                    $item->product,
                    $qty,
                    [
                        'reason' => 'PO '.$locked->po_number.' receipt '.$receipt->receipt_number,
                        'notes' => $notes,
                        'unit_cost' => $item->unit_cost,
                        'admin' => $admin,
                        'reference' => $receipt,
                    ],
                    $item->variant_id,
                    $warehouse,
                    InventoryService::TYPE_PURCHASE,
                );

                if ($item->product) {
                    $item->product->forceFill([
                        'purchase_cost' => $item->unit_cost,
                    ])->save();
                }
            }

            $locked->load('items');

            if ($locked->isFullyReceived()) {
                $locked->update([
                    'status' => Purchase::STATUS_RECEIVED,
                    'received_at' => now(),
                ]);
            } else {
                $locked->update([
                    'status' => Purchase::STATUS_PARTIAL,
                ]);
            }

            return $receipt->fresh(['items.purchaseItem', 'purchase']);
        });
    }

    /**
     * Inventory valuation snapshot for reports.
     *
     * @return array{units: int, value: string, lines: int}
     */
    public function inventoryValuation(?Warehouse $warehouse = null): array
    {
        $warehouse ??= $this->inventory->defaultWarehouse();

        $balances = InventoryBalance::query()
            ->where('warehouse_id', $warehouse->id)
            ->get(['qty_on_hand', 'avg_unit_cost']);

        $units = 0;
        $value = 0.0;
        foreach ($balances as $balance) {
            $onHand = max(0, (int) $balance->qty_on_hand);
            $units += $onHand;
            if ($balance->avg_unit_cost !== null) {
                $value += $onHand * (float) $balance->avg_unit_cost;
            }
        }

        return [
            'units' => $units,
            'value' => number_format($value, 2, '.', ''),
            'lines' => $balances->count(),
        ];
    }

    /**
     * @param  list<array{product_id:int, variant_id?:int|null, qty_ordered:int, unit_cost:float|string}>  $lines
     */
    private function syncLines(Purchase $purchase, array $lines): void
    {
        if ($lines === []) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one purchase line.',
            ]);
        }

        foreach ($lines as $index => $line) {
            $product = Product::query()->findOrFail($line['product_id']);
            $variant = $this->inventory->resolveVariant($product, $line['variant_id'] ?? null);
            $qty = max(1, (int) $line['qty_ordered']);
            $unitCost = number_format((float) $line['unit_cost'], 2, '.', '');

            PurchaseItem::query()->create([
                'purchase_id' => $purchase->id,
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'qty_ordered' => $qty,
                'qty_received' => 0,
                'unit_cost' => $unitCost,
                'line_total' => number_format($qty * (float) $unitCost, 2, '.', ''),
            ]);
        }
    }

    private function recalculateTotals(Purchase $purchase): void
    {
        $subtotal = (float) $purchase->items()->sum('line_total');
        $purchase->update([
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'tax_total' => '0.00',
            'grand_total' => number_format($subtotal, 2, '.', ''),
        ]);
    }

    private function nextPoNumber(): string
    {
        do {
            $number = 'PO-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Purchase::query()->where('po_number', $number)->exists());

        return $number;
    }

    private function nextReceiptNumber(): string
    {
        do {
            $number = 'RCV-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (PurchaseReceipt::query()->where('receipt_number', $number)->exists());

        return $number;
    }
}
