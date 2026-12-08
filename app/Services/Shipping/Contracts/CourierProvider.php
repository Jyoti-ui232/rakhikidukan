<?php

namespace App\Services\Shipping\Contracts;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;

interface CourierProvider
{
    public function code(): string;

    public function supportsBooking(): bool;

    /**
     * Attempt a real booking. Must never invent AWB/labels.
     * Return booking_confirmed=false when the provider cannot confirm.
     *
     * @param  array<string, mixed>  $options
     * @return array{
     *   booking_confirmed: bool,
     *   tracking_number?: string|null,
     *   provider_shipment_id?: string|null,
     *   label_url?: string|null,
     *   label_path?: string|null,
     *   status?: string,
     *   message?: string,
     *   raw?: array<string, mixed>|null
     * }
     */
    public function book(Order $order, Courier $courier, Shipment $shipment, array $options = []): array;
}
