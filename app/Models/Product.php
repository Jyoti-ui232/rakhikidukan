<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'sku',
        'barcode',
        'short_description',
        'description',
        'specification',
        'purchase_cost',
        'is_featured',
        'is_bestseller',
        'is_trending',
        'is_new',
        'is_active',
        'gift_wrap_available',
        'requires_shipping',
        'stock_qty',
        'sales_count',
        'meta_title',
        'meta_description',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'specification' => 'array',
            'purchase_cost' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_bestseller' => 'boolean',
            'is_trending' => 'boolean',
            'is_new' => 'boolean',
            'is_active' => 'boolean',
            'gift_wrap_available' => 'boolean',
            'requires_shipping' => 'boolean',
            'stock_qty' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true)->orderBy('sort_order');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function countryPrices(): HasMany
    {
        return $this->hasMany(ProductCountryPrice::class);
    }

    public function countryAvailabilities(): HasMany
    {
        return $this->hasMany(ProductCountryAvailability::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function inventoryBalances(): HasMany
    {
        return $this->hasMany(InventoryBalance::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->approved()->latest('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $builder): void {
                $builder->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeAvailableInCountry(Builder $query, int $countryId): Builder
    {
        return $query->where(function (Builder $builder) use ($countryId): void {
            $builder
                ->whereDoesntHave('countryAvailabilities', function (Builder $availability) use ($countryId): void {
                    $availability->where('country_id', $countryId);
                })
                ->orWhereHas('countryAvailabilities', function (Builder $availability) use ($countryId): void {
                    $availability
                        ->where('country_id', $countryId)
                        ->where('is_available', true);
                });
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

        return $query->where(function (Builder $builder) use ($like): void {
            $builder->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('categories', function (Builder $categories) use ($like): void {
                    $categories->where('is_active', true)
                        ->where(function (Builder $inner) use ($like): void {
                            $inner->where('name', 'like', $like)
                                ->orWhere('slug', 'like', $like);
                        });
                });
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
