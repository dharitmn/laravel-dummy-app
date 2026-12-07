<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Http\Requests\ShippingMethodRequest;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Services\ShippingService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShippingMethodController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ShippingService $shipping)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', ShippingMethod::class);

        return view('shipping.index', ['methods' => ShippingMethod::query()->ordered()->get()]);
    }

    public function create(): View
    {
        $this->authorize('create', ShippingMethod::class);

        return view('shipping.create');
    }

    public function store(ShippingMethodRequest $request): RedirectResponse
    {
        $method = $this->shipping->create($request->methodData());

        return redirect()->route('shipping-methods.index')->with('success', "Shipping method {$method->name} created.");
    }

    public function edit(ShippingMethod $shippingMethod): View
    {
        $this->authorize('update', $shippingMethod);

        return view('shipping.edit', ['method' => $shippingMethod]);
    }

    public function update(ShippingMethodRequest $request, ShippingMethod $shippingMethod): RedirectResponse
    {
        $this->shipping->update($shippingMethod, $request->methodData());

        return redirect()->route('shipping-methods.index')->with('success', "Shipping method {$shippingMethod->name} updated.");
    }

    public function destroy(ShippingMethod $shippingMethod): RedirectResponse
    {
        $this->authorize('delete', $shippingMethod);

        $this->shipping->delete($shippingMethod);

        return redirect()->route('shipping-methods.index')->with('success', "Shipping method {$shippingMethod->name} deleted.");
    }
}
