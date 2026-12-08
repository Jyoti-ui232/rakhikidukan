<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DeliverySlot extends Model
{
    protected $fillable = [
        'name',
        'time_range',
        'type',
        'extra_charge',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'extra_charge' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function label(): string
    {
        $range = trim((string) $this->time_range);

        return $range === '' ? (string) $this->name : $this->name.' · '.$range;
    }
}
