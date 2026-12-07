<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Api\ShopperAddressRequest;
use App\Modules\Account\Http\Resources\ShopperAddressResource;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Account\Services\AddressService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopperAddressController extends Controller
{
    use ApiResponses, AuthorizesRequests;

    public function __construct(protected AddressService $addresses)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $addresses = ShopperAddress::query()
            ->where('shopper_account_id', $request->user()->id)
            ->orderByDesc('is_default_shipping')
            ->latest('id')
            ->get();

        return $this->success(ShopperAddressResource::collection($addresses)->resolve());
    }

    public function store(ShopperAddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($request->user(), $request->validated());

        return $this->created(new ShopperAddressResource($address), 'Address saved.');
    }

    public function update(ShopperAddressRequest $request, ShopperAddress $address): JsonResponse
    {
        $this->authorize('update', $address);

        $this->addresses->update($address, $request->validated());

        return $this->success(new ShopperAddressResource($address->fresh()), 'Address updated.');
    }

    public function destroy(ShopperAddress $address): JsonResponse
    {
        $this->authorize('delete', $address);

        $this->addresses->delete($address);

        return $this->noContent('Address deleted.');
    }
}
