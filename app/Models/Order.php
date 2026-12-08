<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number',
        'user_id',
        'guest_email',
        'status',
        'payment_status',
        'payment_method',
        'razorpay_order_id',
        'country_id',
        'country_iso2',
        'country_name',
        'currency_code',
        'currency_symbol',
        'exchange_rate_used',
        'subtotal',
        'discount',
        'shipping',
        'tax',
        'gift_wrap_total',
        'grand_total',
        'refunded_total',
        'coupon_code',
        'shipping_method_code',
        'shipping_method_label',
        'shipping_source',
        'tax_label',
        'tax_source',
        'billing_snapshot',
        'shipping_snapshot',
        'gift_message',
        'delivery_date',
        'delivery_slot_id',
        'delivery_slot_label',
        'delivery_slot_fee',
        'notes',
        'tracking_number',
        'tracking_courier',
        'tracking_url',
        'idempotency_key',
        'placed_at',
        'paid_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate_used' => 'decimal:8',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping' => 'decimal:2',
            'tax' => 'decimal:2',
            'gift_wrap_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'refunded_total' => 'decimal:2',
            'billing_snapshot' => 'array',
            'shipping_snapshot' => 'array',
            'delivery_date' => 'date',
            'delivery_slot_fee' => 'decimal:2',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliverySlot(): BelongsTo
    {
        return $this->belongsTo(DeliverySlot::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function adminNotes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class)->latest('id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class)->latest('id');
    }

    public function awaitsOnlinePayment(): bool
    {
        return in_array($this->payment_method, ['pending_online', 'razorpay'], true)
            && in_array($this->payment_status, ['awaiting_payment', 'pending'], true);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid' || $this->paid_at !== null;
    }

    /**
     * Status timeline for customer tracking UI (courier integration later).
     *
     * @return list<array{key: string, label: string, done: bool, current: bool}>
     */
    public function trackingSteps(): array
    {
        $sequence = ['placed', 'paid', 'processing', 'shipped', 'delivered'];
        $labels = [
            'placed' => 'Order placed',
            'paid' => 'Payment confirmed',
            'processing' => 'Preparing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
        ];

        $status = $this->status;
        if ($status === 'placed' && $this->isPaid()) {
            $status = 'paid';
        }

        $currentIndex = array_search($status, $sequence, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $steps = [];
        foreach ($sequence as $index => $key) {
            if ($key === 'paid' && $this->payment_method === 'cod') {
                continue;
            }

            $steps[] = [
                'key' => $key,
                'label' => $labels[$key],
                'done' => $index < $currentIndex || ($index === $currentIndex && in_array($status, ['delivered'], true)),
                'current' => $index === $currentIndex && $status !== 'delivered',
            ];
        }

        if ($status === 'delivered') {
            foreach ($steps as &$step) {
                $step['done'] = true;
                $step['current'] = $step['key'] === 'delivered';
            }
            unset($step);
        }

        return array_values($steps);
    }

    public function customerEmail(): ?string
    {
        return $this->guest_email
            ?: ($this->shipping_snapshot['email'] ?? null)
            ?: $this->user?->email;
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }
}
