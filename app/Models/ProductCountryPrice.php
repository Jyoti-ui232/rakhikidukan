<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCountryPrice extends Model
{
    protected $fillable = [
        'product_id',
        'country_id',
        'currency_id',
        'regular_price',
        'sale_price',
        'sale_starts_at',
        'sale_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function isOnSale(): bool
    {
        if ($this->sale_price === null) {
            return false;
        }

        $now = now();

        if ($this->sale_starts_at && $now->lt($this->sale_starts_at)) {
            return false;
        }

        if ($this->sale_ends_at && $now->gt($this->sale_ends_at)) {
            return false;
        }

        return (float) $this->sale_price < (float) $this->regular_price;
    }

    public function effectiveAmount(): string
    {
        return $this->isOnSale()
            ? (string) $this->sale_price
            : (string) $this->regular_price;
    }
}
