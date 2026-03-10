<?php

namespace App\Services;

use App\Adapters\Gateway1Adapter;
use App\Adapters\Gateway2Adapter;
use App\Contracts\GatewayAdapterInterface;
use App\Models\Gateway;
use Illuminate\Support\Str;

class GatewayAdapterFactory
{
    public function __construct(
        private string $gateway1Url,
        private string $gateway1Email,
        private string $gateway1Token,
        private string $gateway2Url,
        private string $gateway2AuthToken,
        private string $gateway2AuthSecret,
    ) {}

    public function forGateway(Gateway $gateway): ?GatewayAdapterInterface
    {
        $name = Str::lower($gateway->name);
        if (Str::contains($name, '1')) {
            return new Gateway1Adapter(
                $this->gateway1Url,
                $this->gateway1Email,
                $this->gateway1Token,
            );
        }
        if (Str::contains($name, '2')) {
            return new Gateway2Adapter(
                $this->gateway2Url,
                $this->gateway2AuthToken,
                $this->gateway2AuthSecret,
            );
        }

        return null;
    }
}
