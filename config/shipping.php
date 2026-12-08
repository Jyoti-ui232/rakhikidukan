<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Courier providers
    |--------------------------------------------------------------------------
    |
    | Booking/labels are never invented. A provider must return booking_confirmed
    | with a real provider_shipment_id (or equivalent) before a label is stored.
    | Without live API credentials, only the manual provider is usable — and
    | manual never generates fake AWB/labels.
    |
    */

    'default_provider' => env('SHIPPING_DEFAULT_PROVIDER', 'manual'),

    'providers' => [
        'manual' => [
            'driver' => 'manual',
            'label' => 'Manual / already booked outside admin',
        ],
        // Placeholder for a future live integration. Disabled until keys exist.
        'http_stub' => [
            'driver' => 'http_stub',
            'label' => 'HTTP courier stub (requires SHIPPING_HTTP_STUB_URL)',
            'base_url' => env('SHIPPING_HTTP_STUB_URL'),
            'api_key' => env('SHIPPING_HTTP_STUB_API_KEY'),
            'enabled' => (bool) env('SHIPPING_HTTP_STUB_ENABLED', false),
        ],
    ],

];
