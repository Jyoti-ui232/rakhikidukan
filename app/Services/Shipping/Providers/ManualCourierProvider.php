<?php

namespace App\Services\Shipping\Providers;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\Contracts\CourierProvider;

/**
 * Manual provider: admin attaches a tracking number already obtained outside
 * the admin. Never generates AWB or labels.
 */
class ManualCourierProvider implements CourierProvider
{
    public function code(): string
    {
        return 'manual';
    }

    public function supportsBooking(): bool
    {
        return false;
    }

    public function book(Order $order, Courier $courier, Shipment $shipment, array $options = []): array
    {
        return [
            'booking_confirmed' => false,
            'status' => Shipment::STATUS_FAILED,
            'message' => 'Manual courier does not book shipments or create labels. Enter a real tracking number obtained from the courier, or configure a live provider.',
            'raw' => null,
        ];
    }
}
