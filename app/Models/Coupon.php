<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order',
        'max_discount',
        'usage_limit',
        'usage_per_customer',
        'times_used',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function customerUsageCount(?int $userId, ?string $email = null): int
    {
        if (! $userId && ! filled($email)) {
            return 0;
        }

        return (int) $this->redemptions()
            ->where(function ($builder) use ($userId, $email): void {
                if ($userId) {
                    $builder->where('user_id', $userId);
                }
                if (filled($email)) {
                    $method = $userId ? 'orWhereRaw' : 'whereRaw';
                    $builder->{$method}('LOWER(email) = ?', [strtolower((string) $email)]);
                }
            })
            ->count();
    }

    public function canBeUsedBy(?int $userId, ?string $email = null): bool
    {
        if (! $this->isUsable()) {
            return false;
        }

        if ($this->usage_per_customer === null) {
            return true;
        }

        return $this->customerUsageCount($userId, $email) < (int) $this->usage_per_customer;
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $builder) use ($now): void {
                $builder->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $builder) use ($now): void {
                $builder->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isUsable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && now()->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && now()->gt($this->ends_at)) {
            return false;
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    public function discountForSubtotal(string $subtotal): string
    {
        $sub = (float) $subtotal;

        if ($this->min_order !== null && $sub < (float) $this->min_order) {
            return '0.00';
        }

        $discount = match ($this->type) {
            'percent' => $sub * ((float) $this->value / 100),
            'fixed' => (float) $this->value,
            default => 0.0,
        };

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        $discount = min($discount, $sub);

        return number_format(max(0, $discount), 2, '.', '');
    }
}
