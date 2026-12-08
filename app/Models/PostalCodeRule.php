<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostalCodeRule extends Model
{
    protected $fillable = [
        'country_id',
        'pattern',
        'postal_from',
        'postal_to',
        'is_serviceable',
        'extra_days',
        'extra_fee',
        'label',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_serviceable' => 'boolean',
            'is_active' => 'boolean',
            'extra_fee' => 'decimal:2',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function matches(string $postalCode): bool
    {
        $code = trim($postalCode);

        if ($this->pattern) {
            $pattern = $this->pattern;
            if (@preg_match('/'.$pattern.'/i', '') === false) {
                return strcasecmp($pattern, $code) === 0;
            }

            return (bool) preg_match('/'.$pattern.'/i', $code);
        }

        if ($this->postal_from !== null && $this->postal_to !== null) {
            return strcmp($code, $this->postal_from) >= 0
                && strcmp($code, $this->postal_to) <= 0;
        }

        return false;
    }
}
