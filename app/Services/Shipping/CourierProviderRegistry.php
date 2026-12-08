<?php

namespace App\Services\Shipping;

use App\Services\Shipping\Contracts\CourierProvider;
use App\Services\Shipping\Providers\HttpStubCourierProvider;
use App\Services\Shipping\Providers\ManualCourierProvider;
use InvalidArgumentException;

class CourierProviderRegistry
{
    /** @var array<string, CourierProvider> */
    private array $providers;

    public function __construct()
    {
        $this->providers = [
            'manual' => new ManualCourierProvider,
            'http_stub' => new HttpStubCourierProvider,
        ];
    }

    public function get(string $code): CourierProvider
    {
        $code = strtolower(trim($code));

        if (! isset($this->providers[$code])) {
            throw new InvalidArgumentException('Unknown courier provider: '.$code);
        }

        return $this->providers[$code];
    }
}
