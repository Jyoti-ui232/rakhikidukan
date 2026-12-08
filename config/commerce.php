<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default shopping context
    |--------------------------------------------------------------------------
    |
    | India and INR are the launch defaults and config fallback when the
    | countries/currencies tables are empty. Phase 5 storefront prefers
    | active DB records. Nothing here hardcodes a product price.
    |
    */

    'default_country' => [
        'name' => 'India',
        'iso2' => 'IN',
    ],

    'default_currency' => [
        'name' => 'Indian Rupee',
        'code' => 'INR',
        'symbol' => '₹',
        'decimal_places' => 2,
    ],

    /*
    | Guest checkout is enabled for Phase 6.
    */
    'guest_checkout' => true,

    /*
    | Cash on delivery is allowed only for India. Online pay uses Razorpay.
    */
    'cod_country_iso2' => ['IN'],

    /*
    | Shipping / tax / gift-wrap money must come from admin tables or these
    | explicit placeholders. Never invent destination fees in application code.
    */
    'shipping' => [
        'placeholder_amount' => 0,
        'placeholder_label' => 'Shipping (rate not configured — charged as 0.00 until admin rates are set)',
    ],

    'tax' => [
        'placeholder_amount' => 0,
        'placeholder_label' => 'Tax (rate not configured — charged as 0.00 until admin rates are set)',
    ],

    'gift_wrap' => [
        // null = explicit zero placeholder until owner sets a fee.
        'fee' => null,
        'label' => 'Gift wrap',
        'placeholder_label' => 'Gift wrap (fee not configured — 0.00 placeholder)',
    ],

    'super_admin' => [
        'name' => env('ADMIN_NAME', 'Super Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
