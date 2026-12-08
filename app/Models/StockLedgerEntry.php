<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockLedgerEntry extends Model
{
    public $timestamps = false;

    protected $table = 'stock_ledger';

    protected $fillable = [
        'warehouse_id',
        'product_id',
        'variant_id',
        'type',
        'qty_change',
        'qty_after',
        'qty_reserved_after',
        'unit_cost',
        'reason',
        'notes',
        'reference_type',
        'reference_id',
        'admin_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'qty_change' => 'integer',
            'qty_after' => 'integer',
            'qty_reserved_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'created_at' => 'datetime',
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

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
