<?php

namespace App\Services\Orders;

use App\Models\Admin;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderRefund;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\StockLedgerEntry;
use App\Models\Transaction;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** @var array<string, list<string>> */
    public const STATUS_TRANSITIONS = [
        'placed' => ['processing', 'cancelled'],
        'paid' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly InventoryService $inventory,
    ) {}

    /**
     * @return list<string>
     */
    public function allowedNextStatuses(Order $order): array
    {
        return self::STATUS_TRANSITIONS[$order->status] ?? [];
    }

    /**
     * @param  array{tracking_number?: string|null, tracking_courier?: string|null, tracking_url?: string|null, note?: string|null}  $meta
     */
    public function transitionStatus(Order $order, string $toStatus, ?Admin $admin = null, array $meta = []): Order
    {
        $toStatus = strtolower(trim($toStatus));
        $allowed = $this->allowedNextStatuses($order);

        if (! in_array($toStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Cannot move order from {$order->status} to {$toStatus}.",
            ]);
        }

        return DB::transaction(function () use ($order, $toStatus, $admin, $meta): Order {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($toStatus, $this->allowedNextStatuses($locked), true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot move order from {$locked->status} to {$toStatus}.",
                ]);
            }

            $from = $locked->status;
            $updates = ['status' => $toStatus];

            if ($toStatus === 'shipped') {
                if (array_key_exists('tracking_number', $meta)) {
                    $updates['tracking_number'] = $meta['tracking_number'] ?: null;
                }
                if (array_key_exists('tracking_courier', $meta)) {
                    $updates['tracking_courier'] = $meta['tracking_courier'] ?: null;
                }
                if (array_key_exists('tracking_url', $meta)) {
                    $updates['tracking_url'] = $meta['tracking_url'] ?: null;
                }
            }

            $locked->forceFill($updates)->save();

            $this->recordHistory($locked, $from, $toStatus, $locked->payment_status, $locked->payment_status, $admin, $meta['note'] ?? null);

            $fresh = $locked->fresh();

            if ($toStatus === 'shipped') {
                app(\App\Services\Notifications\CommerceNotifier::class)->orderShipped($fresh);
            }

            return $fresh;
        });
    }

    /**
     * @param  array{reason?: string|null, note?: string|null}  $meta
     */
    public function cancel(Order $order, ?Admin $admin = null, array $meta = []): Order
    {
        if ($order->status === 'cancelled') {
            return $order;
        }

        if (in_array($order->status, ['shipped', 'delivered'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Shipped or delivered orders cannot be cancelled. Record a refund or return instead.',
            ]);
        }

        return DB::transaction(function () use ($order, $admin, $meta): Order {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled') {
                return $locked;
            }

            if (in_array($locked->status, ['shipped', 'delivered'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Shipped or delivered orders cannot be cancelled.',
                ]);
            }

            $from = $locked->status;
            $fromPayment = $locked->payment_status;

            $this->releaseStockForCancel($locked, $admin);

            $locked->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $meta['reason'] ?? null,
                'payment_status' => in_array($locked->payment_status, ['paid', 'partially_refunded'], true)
                    ? $locked->payment_status
                    : 'cancelled',
            ])->save();

            $this->recordHistory(
                $locked,
                $from,
                'cancelled',
                $fromPayment,
                $locked->payment_status,
                $admin,
                $meta['note'] ?? ($meta['reason'] ?? 'Order cancelled'),
            );

            return $locked->fresh(['items']);
        });
    }

    /**
     * Manual payment status update (COD collected, mark awaiting, etc.).
     */
    public function updatePaymentStatus(Order $order, string $paymentStatus, ?Admin $admin = null, ?string $note = null): Order
    {
        $paymentStatus = strtolower(trim($paymentStatus));
        $allowed = ['awaiting_payment', 'pending', 'paid', 'failed', 'cancelled', 'partially_refunded', 'refunded'];

        if (! in_array($paymentStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'payment_status' => 'Invalid payment status.',
            ]);
        }

        return DB::transaction(function () use ($order, $paymentStatus, $admin, $note): Order {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled' && $paymentStatus === 'paid') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Cannot mark a cancelled order as paid.',
                ]);
            }

            $fromStatus = $locked->status;
            $fromPayment = $locked->payment_status;

            $updates = ['payment_status' => $paymentStatus];

            if ($paymentStatus === 'paid' && ! $locked->paid_at) {
                $updates['paid_at'] = now();
                if ($locked->status === 'placed') {
                    $updates['status'] = 'paid';
                }

                $payment = Payment::query()
                    ->where('order_id', $locked->id)
                    ->latest('id')
                    ->first();

                if ($payment && $payment->status !== 'paid') {
                    $payment->forceFill([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ])->save();

                    Transaction::query()->firstOrCreate(
                        [
                            'payment_id' => $payment->id,
                            'type' => 'charge',
                            'gateway_ref' => 'admin-mark-paid-'.$payment->id,
                        ],
                        [
                            'amount' => $payment->amount,
                            'status' => 'success',
                            'payload' => ['source' => 'admin_payment_status'],
                        ]
                    );
                }

                $this->commitReservedIfNeeded($locked);
            }

            $locked->forceFill($updates)->save();

            $this->recordHistory(
                $locked,
                $fromStatus,
                $locked->status,
                $fromPayment,
                $paymentStatus,
                $admin,
                $note ?? 'Payment status updated',
            );

            return $locked->fresh();
        });
    }

    /**
     * Record a refund (manual/admin). Does not call Razorpay API — records ledger only.
     *
     * @param  array{amount: float|string, reason?: string|null, method?: string|null, gateway_ref?: string|null}  $data
     */
    public function recordRefund(Order $order, array $data, ?Admin $admin = null): OrderRefund
    {
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Refund amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($order, $data, $amount, $admin): OrderRefund {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $already = (float) $locked->refunded_total;
            $max = (float) $locked->grand_total;

            if ($already + $amount > $max + 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund would exceed the order total (remaining '.number_format(max(0, $max - $already), 2, '.', '').').',
                ]);
            }

            $payment = Payment::query()
                ->where('order_id', $locked->id)
                ->where('status', 'paid')
                ->latest('id')
                ->first()
                ?? Payment::query()->where('order_id', $locked->id)->latest('id')->first();

            $refund = OrderRefund::query()->create([
                'order_id' => $locked->id,
                'payment_id' => $payment?->id,
                'admin_id' => $admin?->id,
                'amount' => number_format($amount, 2, '.', ''),
                'currency_code' => $locked->currency_code,
                'status' => OrderRefund::STATUS_RECORDED,
                'method' => $data['method'] ?? 'manual',
                'reason' => $data['reason'] ?? null,
                'gateway_ref' => $data['gateway_ref'] ?? null,
                'payload' => ['source' => 'admin'],
                'refunded_at' => now(),
            ]);

            if ($payment) {
                Transaction::query()->create([
                    'payment_id' => $payment->id,
                    'type' => 'refund',
                    'amount' => number_format($amount, 2, '.', ''),
                    'status' => 'success',
                    'gateway_ref' => $data['gateway_ref'] ?? ('refund-'.$refund->id),
                    'payload' => [
                        'order_refund_id' => $refund->id,
                        'reason' => $data['reason'] ?? null,
                    ],
                ]);
            }

            $newRefunded = number_format($already + $amount, 2, '.', '');
            $fromPayment = $locked->payment_status;
            $paymentStatus = ((float) $newRefunded + 0.0001) >= (float) $locked->grand_total
                ? 'refunded'
                : 'partially_refunded';

            $locked->forceFill([
                'refunded_total' => $newRefunded,
                'payment_status' => $paymentStatus,
            ])->save();

            $this->recordHistory(
                $locked,
                $locked->status,
                $locked->status,
                $fromPayment,
                $paymentStatus,
                $admin,
                'Refund '.$newRefunded.' '.$locked->currency_code,
            );

            $freshRefund = $refund->fresh();
            app(\App\Services\Notifications\CommerceNotifier::class)->refundRecorded($locked->fresh(['user']), $freshRefund);

            return $freshRefund;
        });
    }

    public function addNote(Order $order, string $body, ?Admin $admin = null, bool $customerVisible = false): OrderNote
    {
        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => 'Note cannot be empty.',
            ]);
        }

        return OrderNote::query()->create([
            'order_id' => $order->id,
            'admin_id' => $admin?->id,
            'body' => $body,
            'is_customer_visible' => $customerVisible,
        ]);
    }

    /**
     * Update courier tracking without necessarily changing status.
     *
     * @param  array{tracking_number?: string|null, tracking_courier?: string|null, tracking_url?: string|null}  $data
     */
    public function updateTracking(Order $order, array $data, ?Admin $admin = null): Order
    {
        $order->forceFill([
            'tracking_number' => $data['tracking_number'] ?? $order->tracking_number,
            'tracking_courier' => $data['tracking_courier'] ?? $order->tracking_courier,
            'tracking_url' => $data['tracking_url'] ?? $order->tracking_url,
        ])->save();

        $this->recordHistory(
            $order,
            $order->status,
            $order->status,
            $order->payment_status,
            $order->payment_status,
            $admin,
            'Tracking updated',
        );

        return $order->fresh();
    }

    private function releaseStockForCancel(Order $order, ?Admin $admin): void
    {
        if (! $this->inventory->tablesReady()) {
            $order->loadMissing('items.product');
            foreach ($order->items as $item) {
                if ($item->product && $item->product->stock_qty !== null) {
                    $item->product->increment('stock_qty', (int) $item->qty);
                }
            }

            return;
        }

        $order->loadMissing('items.product');
        $warehouse = $this->inventory->defaultWarehouse();

        foreach ($order->items as $item) {
            if (! $item->product) {
                continue;
            }

            $variant = $this->inventory->resolveVariant($item->product, $item->variant_id);
            $qty = (int) $item->qty;
            $meta = [
                'reason' => 'Cancel '.$order->order_number,
                'reference' => $order,
                'admin' => $admin,
                'notes' => 'order_cancel',
            ];

            $balance = InventoryBalance::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('variant_id', $variant->id)
                ->first();

            if (! $balance) {
                continue;
            }

            $alreadyReleased = StockLedgerEntry::query()
                ->where('reference_type', $order->getMorphClass())
                ->where('reference_id', $order->id)
                ->where('variant_id', $variant->id)
                ->whereIn('type', [InventoryService::TYPE_RELEASE, InventoryService::TYPE_CANCEL])
                ->exists();

            if ($alreadyReleased) {
                continue;
            }

            $hasSale = StockLedgerEntry::query()
                ->where('reference_type', $order->getMorphClass())
                ->where('reference_id', $order->id)
                ->where('variant_id', $variant->id)
                ->where('type', InventoryService::TYPE_SALE)
                ->exists();

            if ($balance->qty_reserved >= $qty) {
                $this->inventory->release($item->product, $qty, $meta, $variant->id);
                continue;
            }

            if ($hasSale || $order->payment_method === 'cod' || $order->isPaid()) {
                $this->inventory->restockCancel($item->product, $qty, $meta, $variant->id);
            }
        }
    }

    private function commitReservedIfNeeded(Order $order): void
    {
        if (! $this->inventory->tablesReady()) {
            return;
        }

        $order->loadMissing('items.product');
        $warehouse = $this->inventory->defaultWarehouse();

        foreach ($order->items as $item) {
            if (! $item->product) {
                continue;
            }

            $variant = $this->inventory->resolveVariant($item->product, $item->variant_id);
            $balance = InventoryBalance::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('variant_id', $variant->id)
                ->first();

            if (! $balance || $balance->qty_reserved < (int) $item->qty) {
                continue;
            }

            $this->inventory->commitSale(
                $item->product,
                (int) $item->qty,
                [
                    'reason' => 'Admin paid '.$order->order_number,
                    'reference' => $order,
                    'notes' => 'admin_mark_paid',
                ],
                $variant->id,
                null,
                true,
            );
        }
    }

    private function recordHistory(
        Order $order,
        ?string $fromStatus,
        string $toStatus,
        ?string $fromPayment,
        ?string $toPayment,
        ?Admin $admin,
        ?string $note,
    ): void {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'from_payment_status' => $fromPayment,
            'to_payment_status' => $toPayment,
            'admin_id' => $admin?->id,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
