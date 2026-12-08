<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'iso2',
        'iso3',
        'phone_code',
        'flag_path',
        'default_currency_id',
        'is_default',
        'is_active',
        'shipping_enabled',
        'tax_enabled',
        'contact_email',
        'contact_phone',
        'delivery_estimate_min_days',
        'delivery_estimate_max_days',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'shipping_enabled' => 'boolean',
            'tax_enabled' => 'boolean',
            'delivery_estimate_min_days' => 'integer',
            'delivery_estimate_max_days' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function defaultCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'default_currency_id');
    }

    public function productCountryPrices(): HasMany
    {
        return $this->hasMany(ProductCountryPrice::class);
    }

    public function productAvailabilities(): HasMany
    {
        return $this->hasMany(ProductCountryAvailability::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
