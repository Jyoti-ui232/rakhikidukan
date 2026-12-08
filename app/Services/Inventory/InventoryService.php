<?php

namespace App\Services\Inventory;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLedgerEntry;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InventoryService
{
    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_TRANSFER_OUT = 'transfer_out';

    public const TYPE_TRANSFER_IN = 'transfer_in';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_SALE = 'sale';

    public const TYPE_RESERVE = 'reserve';

    public const TYPE_RELEASE = 'release';

    public const TYPE_CANCEL = 'cancel';

    public function defaultWarehouse(): Warehouse
    {
        $warehouse = Warehouse::query()->default()->active()->first()
            ?? Warehouse::query()->active()->orderBy('id')->first();

        if (! $warehouse) {
            throw new RuntimeException('No active warehouse is configured.');
        }

        return $warehouse;
    }

    public function resolveVariant(Product $product, ?int $variantId = null): ProductVariant
    {
        if ($variantId !== null) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->whereKey($variantId)
                ->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Variant does not belong to this product.',
                ]);
            }

            return $variant;
        }

        $variant = $product->variants()
            ->where('is_default', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->first()
            ?? $product->variants()->orderByDesc('is_default')->orderBy('sort_order')->orderBy('id')->first();

        if ($variant) {
            return $variant;
        }

        return ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'Default',
            'sku' => $product->sku ?: ('P'.$product->id.'-DEFAULT'),
            'barcode' => $product->barcode,
            'options' => null,
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    public function availableQty(Product $product, ?int $variantId = null, ?Warehouse $warehouse = null): ?int
    {
        if (! $this->tablesReady()) {
            return $product->stock_qty;
        }

        $warehouse ??= $this->defaultWarehouse();
        $variant = $this->resolveVariant($product, $variantId);
        $balance = InventoryBalance::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('variant_id', $variant->id)
            ->first();

        if (! $balance) {
            return $product->stock_qty;
        }

        return $balance->availableQty();
    }

    /**
     * @param  array{reason?: string|null, notes?: string|null, unit_cost?: float|string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function stockIn(
        Product $product,
        int $qty,
        array $meta = [],
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
        string $type = self::TYPE_IN,
    ): InventoryBalance {
        $qty = $this->assertPositiveQty($qty);

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($qty, $meta, $type) {
            $unitCost = $meta['unit_cost'] ?? null;
            if ($unitCost !== null && $unitCost !== '') {
                $balance->avg_unit_cost = $this->weightedAverageCost(
                    $balance->qty_on_hand,
                    $balance->avg_unit_cost,
                    $qty,
                    (float) $unitCost,
                );
            }

            $balance->qty_on_hand += $qty;
            $balance->save();

            $this->writeLedger($balance, $type, $qty, $meta, $unitCost);

            return $balance;
        });
    }

    /**
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function stockOut(
        Product $product,
        int $qty,
        array $meta = [],
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
        string $type = self::TYPE_OUT,
    ): InventoryBalance {
        $qty = $this->assertPositiveQty($qty);

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($qty, $meta, $type) {
            $this->assertEnoughAvailable($balance, $qty);

            $balance->qty_on_hand -= $qty;
            $balance->save();

            $this->writeLedger($balance, $type, -$qty, $meta, $balance->avg_unit_cost);

            return $balance;
        });
    }

    /**
     * @param  array{reason: string, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function adjust(
        Product $product,
        int $qtyChange,
        array $meta,
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
    ): InventoryBalance {
        if ($qtyChange === 0) {
            throw ValidationException::withMessages([
                'qty_change' => 'Adjustment quantity cannot be zero.',
            ]);
        }

        if (! filled($meta['reason'] ?? null)) {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required for stock adjustments.',
            ]);
        }

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($qtyChange, $meta) {
            $next = $balance->qty_on_hand + $qtyChange;
            if ($next < 0) {
                throw ValidationException::withMessages([
                    'qty_change' => 'Adjustment would make stock negative.',
                ]);
            }

            if ($qtyChange < 0 && $balance->availableQty() < abs($qtyChange)) {
                throw ValidationException::withMessages([
                    'qty_change' => 'Not enough available stock to adjust down (reserved units block this).',
                ]);
            }

            $balance->qty_on_hand = $next;
            $balance->save();

            $this->writeLedger($balance, self::TYPE_ADJUSTMENT, $qtyChange, $meta, $balance->avg_unit_cost);

            return $balance;
        });
    }

    /**
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function transfer(
        Product $product,
        int $qty,
        Warehouse $from,
        Warehouse $to,
        array $meta = [],
        ?int $variantId = null,
    ): void {
        if ($from->id === $to->id) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => 'Choose a different destination warehouse.',
            ]);
        }

        $qty = $this->assertPositiveQty($qty);

        DB::transaction(function () use ($product, $qty, $from, $to, $meta, $variantId): void {
            $this->stockOut($product, $qty, $meta, $variantId, $from, self::TYPE_TRANSFER_OUT);
            $this->stockIn($product, $qty, $meta, $variantId, $to, self::TYPE_TRANSFER_IN);
        });
    }

    /**
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function reserve(
        Product $product,
        int $qty,
        array $meta = [],
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
    ): InventoryBalance {
        $qty = $this->assertPositiveQty($qty);

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($qty, $meta) {
            $this->assertEnoughAvailable($balance, $qty);

            $balance->qty_reserved += $qty;
            $balance->save();

            $this->writeLedger($balance, self::TYPE_RESERVE, 0, $meta, null);

            return $balance;
        });
    }

    /**
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function release(
        Product $product,
        int $qty,
        array $meta = [],
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
    ): InventoryBalance {
        $qty = $this->assertPositiveQty($qty);

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($qty, $meta) {
            if ($balance->qty_reserved < $qty) {
                throw ValidationException::withMessages([
                    'qty' => 'Cannot release more than reserved quantity.',
                ]);
            }

            $balance->qty_reserved -= $qty;
            $balance->save();

            $this->writeLedger($balance, self::TYPE_RELEASE, 0, $meta, null);

            return $balance;
        });
    }

    /**
     * Convert a reservation into a sale (decrements on-hand and reserved).
     *
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function commitSale(
        Product $product,
        int $qty,
        array $meta = [],
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
        bool $fromReservation = false,
    ): InventoryBalance {
        $qty = $this->assertPositiveQty($qty);

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($qty, $meta, $fromReservation) {
            if ($fromReservation) {
                if ($balance->qty_reserved < $qty) {
                    throw ValidationException::withMessages([
                        'qty' => 'Reserved quantity is insufficient for this sale.',
                    ]);
                }
                if ($balance->qty_on_hand < $qty) {
                    throw ValidationException::withMessages([
                        'qty' => 'On-hand quantity is insufficient for this sale.',
                    ]);
                }
                $balance->qty_reserved -= $qty;
                $balance->qty_on_hand -= $qty;
            } else {
                $this->assertEnoughAvailable($balance, $qty);
                $balance->qty_on_hand -= $qty;
            }

            $balance->save();
            $this->writeLedger($balance, self::TYPE_SALE, -$qty, $meta, $balance->avg_unit_cost);

            return $balance;
        });
    }

    /**
     * Restock after a cancelled sale that already reduced on-hand.
     *
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    public function restockCancel(
        Product $product,
        int $qty,
        array $meta = [],
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
    ): InventoryBalance {
        return $this->stockIn($product, $qty, $meta, $variantId, $warehouse, self::TYPE_CANCEL);
    }

    public function syncProductStockQty(Product $product, ?Warehouse $warehouse = null): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        $warehouse ??= $this->defaultWarehouse();
        $totalAvailable = (int) InventoryBalance::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('product_id', $product->id)
            ->selectRaw('COALESCE(SUM(qty_on_hand - qty_reserved), 0) as available')
            ->value('available');

        $product->forceFill(['stock_qty' => $totalAvailable])->save();
    }

    public function ensureBalance(
        Product $product,
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
        ?int $seedOnHand = null,
    ): InventoryBalance {
        $warehouse ??= $this->defaultWarehouse();
        $variant = $this->resolveVariant($product, $variantId);

        $balance = InventoryBalance::query()->firstOrCreate(
            [
                'warehouse_id' => $warehouse->id,
                'variant_id' => $variant->id,
            ],
            [
                'product_id' => $product->id,
                'qty_on_hand' => max(0, (int) ($seedOnHand ?? 0)),
                'qty_reserved' => 0,
                'low_stock_threshold' => 5,
                'avg_unit_cost' => $product->purchase_cost,
            ]
        );

        if ($balance->product_id !== $product->id) {
            $balance->product_id = $product->id;
            $balance->save();
        }

        return $balance;
    }

    public function setLowStockThreshold(
        Product $product,
        int $threshold,
        ?int $variantId = null,
        ?Warehouse $warehouse = null,
    ): InventoryBalance {
        $threshold = max(0, $threshold);

        return $this->mutate($product, $variantId, $warehouse, function (InventoryBalance $balance) use ($threshold) {
            $balance->low_stock_threshold = $threshold;
            $balance->save();

            return $balance;
        });
    }

    public function tablesReady(): bool
    {
        return DB::getSchemaBuilder()->hasTable('inventory_balances')
            && DB::getSchemaBuilder()->hasTable('stock_ledger')
            && DB::getSchemaBuilder()->hasTable('warehouses');
    }

    /**
     * @param  callable(InventoryBalance): InventoryBalance  $callback
     */
    private function mutate(
        Product $product,
        ?int $variantId,
        ?Warehouse $warehouse,
        callable $callback,
    ): InventoryBalance {
        if (! $this->tablesReady()) {
            throw new RuntimeException('Inventory tables are not migrated.');
        }

        return DB::transaction(function () use ($product, $variantId, $warehouse, $callback) {
            $warehouse ??= $this->defaultWarehouse();
            $variant = $this->resolveVariant($product, $variantId);

            InventoryBalance::query()->firstOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'variant_id' => $variant->id,
                ],
                [
                    'product_id' => $product->id,
                    'qty_on_hand' => 0,
                    'qty_reserved' => 0,
                    'low_stock_threshold' => 5,
                    'avg_unit_cost' => $product->purchase_cost,
                ]
            );

            /** @var InventoryBalance $balance */
            $balance = InventoryBalance::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('variant_id', $variant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $balance = $callback($balance);
            $this->syncProductStockQty($product->fresh(), $warehouse);

            return $balance->fresh(['product', 'variant', 'warehouse']);
        });
    }

    /**
     * @param  array{reason?: string|null, notes?: string|null, admin?: Admin|null, reference?: Model|null}  $meta
     */
    private function writeLedger(
        InventoryBalance $balance,
        string $type,
        int $qtyChange,
        array $meta,
        mixed $unitCost,
    ): void {
        $reference = $meta['reference'] ?? null;

        StockLedgerEntry::query()->create([
            'warehouse_id' => $balance->warehouse_id,
            'product_id' => $balance->product_id,
            'variant_id' => $balance->variant_id,
            'type' => $type,
            'qty_change' => $qtyChange,
            'qty_after' => $balance->qty_on_hand,
            'qty_reserved_after' => $balance->qty_reserved,
            'unit_cost' => $unitCost !== null && $unitCost !== '' ? number_format((float) $unitCost, 2, '.', '') : null,
            'reason' => $meta['reason'] ?? null,
            'notes' => $meta['notes'] ?? null,
            'reference_type' => $reference instanceof Model ? $reference->getMorphClass() : null,
            'reference_id' => $reference instanceof Model ? $reference->getKey() : null,
            'admin_id' => ($meta['admin'] ?? null)?->id,
            'created_at' => now(),
        ]);
    }

    private function assertPositiveQty(int $qty): int
    {
        if ($qty < 1) {
            throw ValidationException::withMessages([
                'qty' => 'Quantity must be at least 1.',
            ]);
        }

        return $qty;
    }

    private function assertEnoughAvailable(InventoryBalance $balance, int $qty): void
    {
        if ($balance->availableQty() < $qty) {
            throw ValidationException::withMessages([
                'qty' => 'Only '.$balance->availableQty().' available in stock (negative stock is not allowed).',
            ]);
        }
    }

    private function weightedAverageCost(
        int $currentQty,
        mixed $currentAvg,
        int $incomingQty,
        float $incomingCost,
    ): string {
        $currentQty = max(0, $currentQty);
        if ($currentQty <= 0 || $currentAvg === null) {
            return number_format($incomingCost, 2, '.', '');
        }

        $total = ((float) $currentAvg * $currentQty) + ($incomingCost * $incomingQty);
        $combined = $currentQty + $incomingQty;

        return number_format($combined > 0 ? $total / $combined : $incomingCost, 2, '.', '');
    }
}
