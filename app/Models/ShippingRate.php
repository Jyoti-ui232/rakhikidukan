<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRate extends Model
{
    protected $fillable = [
        'shipping_method_id',
        'country_id',
        'shipping_zone_id',
        'min_weight',
        'max_weight',
        'min_order',
        'max_order',
        'price',
        'free_over_amount',
        'estimate_min_days',
        'estimate_max_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_weight' => 'decimal:3',
            'max_weight' => 'decimal:3',
            'min_order' => 'decimal:2',
            'max_order' => 'decimal:2',
            'price' => 'decimal:2',
            'free_over_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function priceForSubtotal(string $subtotal): string
    {
        $sub = (float) $subtotal;

        if ($this->free_over_amount !== null && $sub >= (float) $this->free_over_amount) {
            return '0.00';
        }

        return number_format((float) $this->price, 2, '.', '');
    }
}
