<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Services;

use App\Modules\Shipping\Contracts\ShippingProvider;
use App\Modules\Shipping\Exceptions\ShippingRuleViolation;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Support\ShippingContext;
use Illuminate\Support\Collection;

/**
 * Shipping methods and their charges (decision D6). Admin edits go through here too.
 */
class ShippingService
{
    /**
     * Active methods that can ship this order, each as [method, charge in paise].
     *
     * @return Collection<int, array{method: ShippingMethod, charge: int}>
     */
    public function options(ShippingContext $context): Collection
    {
        return ShippingMethod::query()->active()->ordered()->get()
            ->map(fn (ShippingMethod $method) => ['method' => $method, 'charge' => $this->provider($method)->charge($method, $context)])
            ->filter(fn (array $option) => $option['charge'] !== null)
            ->values();
    }

    /**
     * @return array{method: ShippingMethod, charge: int}
     */
    public function quote(string $code, ShippingContext $context): array
    {
        $option = $this->options($context)->first(fn (array $option) => $option['method']->code === $code);

        return $option ?? throw new ShippingRuleViolation('This shipping method is not available for your order.');
    }

    public function provider(ShippingMethod $method): ShippingProvider
    {
        $class = config("shop.shipping_drivers.{$method->driver}")
            ?? throw new ShippingRuleViolation("Shipping method {$method->name} uses an unknown driver.");

        return app($class);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ShippingMethod
    {
        return ShippingMethod::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ShippingMethod $method, array $data): ShippingMethod
    {
        $method->update($data);

        return $method;
    }

    public function delete(ShippingMethod $method): void
    {
        $method->delete();
    }
}
