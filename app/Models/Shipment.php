<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_BOOKED = 'booked';

    public const STATUS_LABELLED = 'labelled';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'order_id',
        'courier_id',
        'status',
        'tracking_number',
        'provider_shipment_id',
        'label_path',
        'label_url',
        'booking_confirmed',
        'booking_payload',
        'provider_response',
        'shipped_at',
        'delivered_at',
        'notes',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'booking_confirmed' => 'boolean',
            'booking_payload' => 'array',
            'provider_response' => 'array',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->latest('occurred_at')->latest('id');
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function hasLabel(): bool
    {
        return $this->booking_confirmed && (filled($this->label_path) || filled($this->label_url));
    }
}
