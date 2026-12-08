<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Api\ShopperAddressRequest;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Account\Services\AddressService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The shopper's address book on the storefront. Same AddressService, request and
 * ShopperAddressPolicy (own addresses only) as the customer API.
 */
class AddressController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected AddressService $addresses)
    {
    }

    public function index(Request $request): View
    {
        return view('shop.account.addresses.index', [
            'addresses' => ShopperAddress::query()->where('shopper_account_id', $request->user()->id)
                ->orderByDesc('is_default_shipping')->latest('id')->get(),
            'states' => config('india.gst_states'),
        ]);
    }

    public function create(): View
    {
        return view('shop.account.addresses.form', ['address' => null, 'states' => config('india.gst_states')]);
    }

    public function store(ShopperAddressRequest $request): RedirectResponse
    {
        $this->addresses->create($request->user(), $request->validated());

        return redirect()->route('shop.account.addresses.index')->with('success', 'Address saved.');
    }

    public function edit(ShopperAddress $address): View
    {
        $this->authorize('update', $address);

        return view('shop.account.addresses.form', ['address' => $address, 'states' => config('india.gst_states')]);
    }

    public function update(ShopperAddressRequest $request, ShopperAddress $address): RedirectResponse
    {
        $this->authorize('update', $address);
        $this->addresses->update($address, $request->validated());

        return redirect()->route('shop.account.addresses.index')->with('success', 'Address updated.');
    }

    public function destroy(ShopperAddress $address): RedirectResponse
    {
        $this->authorize('delete', $address);
        $this->addresses->delete($address);

        return redirect()->route('shop.account.addresses.index')->with('success', 'Address deleted.');
    }
}
