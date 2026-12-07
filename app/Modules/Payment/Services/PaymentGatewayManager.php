<?php

declare(strict_types=1);

namespace App\Modules\Payment\Services;

use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Exceptions\GatewayException;

/**
 * Resolves a gateway driver by name from config('shop.payment_gateways'). A payment is
 * always handled by the driver recorded on it, even if the store later switches gateway.
 */
class PaymentGatewayManager
{
    public function default(): PaymentGateway
    {
        return $this->for((string) config('shop.payment_gateway'));
    }

    public function for(string $name): PaymentGateway
    {
        if ($name === 'fake' && app()->environment('production')) {
            throw new GatewayException('The fake payment gateway cannot run in production.');
        }

        $class = config("shop.payment_gateways.{$name}") ?? throw new GatewayException("Unknown payment gateway {$name}.");

        return app($class);
    }

    public function exists(string $name): bool
    {
        return config("shop.payment_gateways.{$name}") !== null;
    }
}
