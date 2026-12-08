<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Transaction;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly RazorpayGateway $razorpay,
        private readonly InventoryService $inventory,
    ) {}

    public function ensureRazorpayOrder(Order $order): Payment
    {
        if (! $order->awaitsOnlinePayment()) {
            throw ValidationException::withMessages([
                'payment' => 'This order is not awaiting online payment.',
            ]);
        }

        $existing = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', 'razorpay')
            ->whereIn('status', ['created', 'pending', 'paid'])
            ->latest('id')
            ->first();

        if ($existing && $existing->isPaid()) {
            return $existing;
        }

        if ($existing && filled($existing->gateway_order_id) && filled($order->razorpay_order_id)) {
            return $existing;
        }

        if (! $this->razorpay->isConfigured()) {
            throw new RuntimeException('Razorpay keys are not configured.');
        }

        $remote = $this->razorpay->createOrder($order);

        return DB::transaction(function () use ($order, $remote, $existing): Payment {
            $order->forceFill([
                'payment_method' => 'razorpay',
                'razorpay_order_id' => $remote['id'],
                'payment_status' => 'awaiting_payment',
            ])->save();

            $payment = $existing ?: new Payment([
                'order_id' => $order->id,
                'gateway' => 'razorpay',
            ]);

            $payment->fill([
                'amount' => $order->grand_total,
                'currency' => $order->currency_code,
                'status' => 'created',
                'gateway_order_id' => $remote['id'],
                'payload' => [
                    'razorpay_order' => $remote,
                ],
            ]);
            $payment->save();

            return $payment->fresh();
        });
    }

    /**
     * @param  array{razorpay_order_id: string, razorpay_payment_id: string, razorpay_signature: string}  $attributes
     */
    public function confirmCheckoutPayment(Order $order, array $attributes): Payment
    {
        if ($order->isPaid()) {
            return Payment::query()
                ->where('order_id', $order->id)
                ->where('status', 'paid')
                ->latest('id')
                ->firstOrFail();
        }

        if (! $this->razorpay->verifyPaymentSignature($attributes)) {
            throw ValidationException::withMessages([
                'payment' => 'Payment signature could not be verified.',
            ]);
        }

        if (
            filled($order->razorpay_order_id)
            && $order->razorpay_order_id !== $attributes['razorpay_order_id']
        ) {
            throw ValidationException::withMessages([
                'payment' => 'Payment does not match this order.',
            ]);
        }

        return $this->markOrderPaid(
            order: $order,
            gatewayPaymentId: $attributes['razorpay_payment_id'],
            gatewayOrderId: $attributes['razorpay_order_id'],
            gatewaySignature: $attributes['razorpay_signature'],
            payload: $attributes,
            source: 'checkout_callback',
        );
    }

    /**
     * Handle Razorpay webhook with signature + duplicate protection.
     *
     * @return array{status: string, event_id: ?string}
     */
    public function handleWebhook(string $rawPayload, ?string $signature): array
    {
        if (! $this->razorpay->hasWebhookSecret()) {
            abort(503, 'Webhook secret is not configured.');
        }

        if (! is_string($signature) || $signature === '' || ! $this->razorpay->verifyWebhookSignature($rawPayload, $signature)) {
            abort(400, 'Invalid webhook signature.');
        }

        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded)) {
            abort(400, 'Invalid webhook payload.');
        }

        $eventId = isset($decoded['id']) && is_string($decoded['id']) ? $decoded['id'] : null;
        $eventType = isset($decoded['event']) && is_string($decoded['event']) ? $decoded['event'] : null;
        $payloadHash = hash('sha256', $rawPayload);

        $existing = PaymentWebhookEvent::query()
            ->where('provider', 'razorpay')
            ->where(function ($query) use ($eventId, $payloadHash): void {
                if ($eventId) {
                    $query->where('event_id', $eventId);
                }
                $query->orWhere('payload_hash', $payloadHash);
            })
            ->first();

        if ($existing && in_array($existing->status, ['processed', 'ignored'], true)) {
            return ['status' => 'duplicate', 'event_id' => $existing->event_id];
        }

        $event = $existing ?: PaymentWebhookEvent::query()->create([
            'provider' => 'razorpay',
            'event_id' => $eventId,
            'event_type' => $eventType,
            'payload_hash' => $payloadHash,
            'status' => 'received',
            'payload' => $decoded,
        ]);

        try {
            if (in_array($eventType, ['payment.captured', 'order.paid'], true)) {
                $this->applyWebhookPayment($decoded);
                $event->forceFill([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'error_message' => null,
                ])->save();
            } else {
                $event->forceFill([
                    'status' => 'ignored',
                    'processed_at' => now(),
                ])->save();
            }
        } catch (\Throwable $e) {
            $event->forceFill([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ])->save();

            throw $e;
        }

        return ['status' => $event->status, 'event_id' => $event->event_id];
    }

    /**
     * @param  array<string, mixed>  $decoded
     */
    private function applyWebhookPayment(array $decoded): void
    {
        $entity = data_get($decoded, 'payload.payment.entity');
        if (! is_array($entity)) {
            $entity = data_get($decoded, 'payload.order.entity');
        }

        if (! is_array($entity)) {
            return;
        }

        $gatewayOrderId = (string) ($entity['order_id'] ?? $entity['id'] ?? '');
        $gatewayPaymentId = (string) ($entity['id'] ?? '');
        $status = (string) ($entity['status'] ?? '');

        if ($gatewayOrderId === '') {
            return;
        }

        $order = Order::query()->where('razorpay_order_id', $gatewayOrderId)->first();
        if (! $order) {
            $payment = Payment::query()->where('gateway_order_id', $gatewayOrderId)->first();
            $order = $payment?->order;
        }

        if (! $order) {
            return;
        }

        if ($order->isPaid()) {
            return;
        }

        if (! in_array($status, ['captured', 'paid'], true) && data_get($decoded, 'event') !== 'order.paid') {
            return;
        }

        $this->markOrderPaid(
            order: $order,
            gatewayPaymentId: str_starts_with($gatewayPaymentId, 'pay_') ? $gatewayPaymentId : (string) data_get($decoded, 'payload.payment.entity.id', $gatewayPaymentId),
            gatewayOrderId: str_starts_with($gatewayOrderId, 'order_') ? $gatewayOrderId : (string) $order->razorpay_order_id,
            gatewaySignature: null,
            payload: $decoded,
            source: 'webhook',
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function markOrderPaid(
        Order $order,
        string $gatewayPaymentId,
        string $gatewayOrderId,
        ?string $gatewaySignature,
        array $payload,
        string $source,
    ): Payment {
        if ($gatewayPaymentId === '' || $gatewayOrderId === '') {
            throw ValidationException::withMessages([
                'payment' => 'Incomplete payment identifiers.',
            ]);
        }

        $duplicate = Payment::query()
            ->where('gateway_payment_id', $gatewayPaymentId)
            ->where('status', 'paid')
            ->first();

        if ($duplicate) {
            return $duplicate;
        }

        return DB::transaction(function () use (
            $order,
            $gatewayPaymentId,
            $gatewayOrderId,
            $gatewaySignature,
            $payload,
            $source,
        ): Payment {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                return Payment::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'paid')
                    ->latest('id')
                    ->firstOrFail();
            }

            $payment = Payment::query()
                ->where('order_id', $locked->id)
                ->where('gateway', 'razorpay')
                ->where(function ($query) use ($gatewayOrderId): void {
                    $query->where('gateway_order_id', $gatewayOrderId)
                        ->orWhereNull('gateway_order_id');
                })
                ->latest('id')
                ->first();

            if (! $payment) {
                $payment = new Payment([
                    'order_id' => $locked->id,
                    'gateway' => 'razorpay',
                    'amount' => $locked->grand_total,
                    'currency' => $locked->currency_code,
                ]);
            }

            $payment->fill([
                'amount' => $locked->grand_total,
                'currency' => $locked->currency_code,
                'status' => 'paid',
                'gateway_order_id' => $gatewayOrderId,
                'gateway_payment_id' => $gatewayPaymentId,
                'gateway_signature' => $gatewaySignature,
                'payload' => array_merge($payment->payload ?? [], [
                    'source' => $source,
                    'confirmation' => $payload,
                ]),
                'paid_at' => now(),
            ]);
            $payment->save();

            Transaction::query()->firstOrCreate(
                [
                    'payment_id' => $payment->id,
                    'gateway_ref' => $gatewayPaymentId,
                    'type' => 'charge',
                ],
                [
                    'amount' => $payment->amount,
                    'status' => 'success',
                    'payload' => ['source' => $source],
                ]
            );

            $locked->forceFill([
                'payment_method' => 'razorpay',
                'payment_status' => 'paid',
                'razorpay_order_id' => $gatewayOrderId,
                'paid_at' => now(),
                'status' => $locked->status === 'placed' ? 'paid' : $locked->status,
            ])->save();

            $this->commitReservedInventory($locked);

            $this->sendPaymentReceivedMail($locked->fresh(['items', 'user']));

            return $payment->fresh();
        });
    }

    public function commitReservedInventory(Order $order): void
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
            $balance = \App\Models\InventoryBalance::query()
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
                    'reason' => 'Payment for '.$order->order_number,
                    'reference' => $order,
                    'notes' => 'commit_reservation',
                ],
                $variant->id,
                null,
                true,
            );
        }
    }

    public function releaseReservedInventory(Order $order, string $reason = 'Order cancelled'): void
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
            $balance = \App\Models\InventoryBalance::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('variant_id', $variant->id)
                ->first();

            if (! $balance || $balance->qty_reserved < (int) $item->qty) {
                continue;
            }

            $this->inventory->release(
                $item->product,
                (int) $item->qty,
                [
                    'reason' => $reason,
                    'reference' => $order,
                ],
                $variant->id,
            );
        }
    }

    public function sendOrderPlacedMail(Order $order): void
    {
        app(\App\Services\Notifications\CommerceNotifier::class)->orderPlaced($order);
    }

    public function sendPaymentReceivedMail(Order $order): void
    {
        app(\App\Services\Notifications\CommerceNotifier::class)->paymentReceived($order);
    }

    public function recordCodPaymentPlaceholder(Order $order): void
    {
        if ($order->payment_method !== 'cod') {
            return;
        }

        Payment::query()->firstOrCreate(
            [
                'order_id' => $order->id,
                'gateway' => 'cod',
            ],
            [
                'amount' => $order->grand_total,
                'currency' => $order->currency_code,
                'status' => 'pending',
                'payload' => ['note' => 'Cash on delivery — collect on delivery'],
            ]
        );
    }
}
