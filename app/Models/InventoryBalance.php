<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryBalance extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'variant_id',
        'qty_on_hand',
        'qty_reserved',
        'low_stock_threshold',
        'avg_unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'qty_on_hand' => 'integer',
            'qty_reserved' => 'integer',
            'low_stock_threshold' => 'integer',
            'avg_unit_cost' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function availableQty(): int
    {
        return max(0, (int) $this->qty_on_hand - (int) $this->qty_reserved);
    }

    public function isLowStock(): bool
    {
        return $this->availableQty() <= (int) $this->low_stock_threshold;
    }

    public function valuation(): float
    {
        if ($this->avg_unit_cost === null) {
            return 0.0;
        }

        return round((float) $this->avg_unit_cost * max(0, (int) $this->qty_on_hand), 2);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw('(qty_on_hand - qty_reserved) <= low_stock_threshold');
    }
}
