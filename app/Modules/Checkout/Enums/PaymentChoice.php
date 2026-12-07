<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Enums;

/**
 * How the shopper pays, as chosen at checkout. "online" uses the configured gateway
 * (shop.payment_gateway); the order records the gateway name or "cod" (decision D3).
 */
enum PaymentChoice: string
{
    case Online = 'online';
    case Cod = 'cod';
}
