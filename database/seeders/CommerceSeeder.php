<?php

namespace Database\Seeders;

use App\Models\Courier;
use App\Models\ShippingMethod;
use Illuminate\Database\Seeder;

class CommerceSeeder extends Seeder
{
    public function run(): void
    {
        // Active method with no country rates — checkout uses explicit 0.00 placeholder.
        ShippingMethod::query()->updateOrCreate(
            ['code' => 'standard'],
            [
                'name' => 'Standard delivery',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Courier::query()->updateOrCreate(
            ['code' => 'manual'],
            [
                'name' => 'Manual / external booking',
                'provider' => 'manual',
                'tracking_url_template' => null,
                'supports_booking' => false,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );
    }
}
