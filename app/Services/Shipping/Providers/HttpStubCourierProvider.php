<?php

namespace App\Services\Shipping\Providers;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\Contracts\CourierProvider;
use Illuminate\Support\Facades\Http;

/**
 * Optional HTTP courier stub. Only confirms booking when the remote API
 * returns booking_confirmed=true with a provider_shipment_id. Never fabricates.
 */
class HttpStubCourierProvider implements CourierProvider
{
    public function code(): string
    {
        return 'http_stub';
    }

    public function supportsBooking(): bool
    {
        $config = config('shipping.providers.http_stub', []);

        return (bool) ($config['enabled'] ?? false)
            && filled($config['base_url'] ?? null)
            && filled($config['api_key'] ?? null);
    }

    public function book(Order $order, Courier $courier, Shipment $shipment, array $options = []): array
    {
        if (! $this->supportsBooking()) {
            return [
                'booking_confirmed' => false,
                'status' => Shipment::STATUS_FAILED,
                'message' => 'HTTP courier stub is not enabled or missing SHIPPING_HTTP_STUB_URL / API key. No fake booking was created.',
                'raw' => null,
            ];
        }

        $config = config('shipping.providers.http_stub');
        $response = Http::withToken((string) $config['api_key'])
            ->acceptJson()
            ->timeout(20)
            ->post(rtrim((string) $config['base_url'], '/').'/shipments', [
                'order_number' => $order->order_number,
                'shipment_id' => $shipment->id,
                'destination' => $order->shipping_snapshot,
                'weight_hint' => $options['weight'] ?? null,
            ]);

        if (! $response->successful()) {
            return [
                'booking_confirmed' => false,
                'status' => Shipment::STATUS_FAILED,
                'message' => 'Courier API rejected the booking (HTTP '.$response->status().'). No label stored.',
                'raw' => ['body' => $response->json() ?? $response->body()],
            ];
        }

        $payload = $response->json() ?? [];
        $confirmed = (bool) ($payload['booking_confirmed'] ?? false);
        $providerId = $payload['provider_shipment_id'] ?? $payload['awb'] ?? null;

        if (! $confirmed || ! filled($providerId)) {
            return [
                'booking_confirmed' => false,
                'status' => Shipment::STATUS_FAILED,
                'message' => 'Courier API response lacked booking confirmation. No fake AWB/label was invented.',
                'raw' => $payload,
            ];
        }

        return [
            'booking_confirmed' => true,
            'tracking_number' => $payload['tracking_number'] ?? $providerId,
            'provider_shipment_id' => (string) $providerId,
            'label_url' => $payload['label_url'] ?? null,
            'label_path' => null,
            'status' => Shipment::STATUS_BOOKED,
            'message' => 'Booking confirmed by provider.',
            'raw' => $payload,
        ];
    }
}
