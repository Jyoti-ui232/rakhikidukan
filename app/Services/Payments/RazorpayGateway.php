<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use RuntimeException;

class RazorpayGateway
{
    public function isConfigured(): bool
    {
        return filled(config('payments.razorpay.key_id'))
            && filled(config('payments.razorpay.key_secret'));
    }

    public function hasWebhookSecret(): bool
    {
        return filled(config('payments.razorpay.webhook_secret'));
    }

    public function keyId(): ?string
    {
        $key = config('payments.razorpay.key_id');

        return filled($key) ? (string) $key : null;
    }

    public function api(): Api
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Razorpay is not configured.');
        }

        return new Api(
            (string) config('payments.razorpay.key_id'),
            (string) config('payments.razorpay.key_secret'),
        );
    }

    /**
     * Create a Razorpay order for the local store order. Amount is in paise.
     *
     * @return array{id: string, amount: int, currency: string, receipt: string}
     */
    public function createOrder(Order $order): array
    {
        $amountPaise = (int) round(((float) $order->grand_total) * 100);

        if ($amountPaise < 100) {
            throw new RuntimeException('Order total is too small for Razorpay.');
        }

        $payload = [
            'receipt' => $order->order_number,
            'amount' => $amountPaise,
            'currency' => strtoupper($order->currency_code ?: (string) config('payments.razorpay.currency', 'INR')),
            'payment_capture' => 1,
            'notes' => [
                'order_number' => $order->order_number,
                'local_order_id' => (string) $order->id,
            ],
        ];

        $remote = $this->api()->order->create($payload);

        return [
            'id' => (string) $remote['id'],
            'amount' => (int) $remote['amount'],
            'currency' => (string) $remote['currency'],
            'receipt' => (string) ($remote['receipt'] ?? $order->order_number),
        ];
    }

    /**
     * @param  array{razorpay_order_id: string, razorpay_payment_id: string, razorpay_signature: string}  $attributes
     */
    public function verifyPaymentSignature(array $attributes): bool
    {
        try {
            $this->api()->utility->verifyPaymentSignature([
                'razorpay_order_id' => $attributes['razorpay_order_id'],
                'razorpay_payment_id' => $attributes['razorpay_payment_id'],
                'razorpay_signature' => $attributes['razorpay_signature'],
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Razorpay payment signature verification failed.', [
                'message' => $e->getMessage(),
                'order_id' => $attributes['razorpay_order_id'] ?? null,
            ]);

            return false;
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = config('payments.razorpay.webhook_secret');

        if (! filled($secret)) {
            return false;
        }

        try {
            $this->api()->utility->verifyWebhookSignature($payload, $signature, (string) $secret);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Razorpay webhook signature verification failed.', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
