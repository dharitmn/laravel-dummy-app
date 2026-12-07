<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Resources;

use App\Modules\Account\Models\ShopperAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ShopperAddress
 */
class ShopperAddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'label' => $this->label,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'landmark' => $this->landmark,
            'city' => $this->city,
            'state_code' => $this->state_code,
            'state' => $this->stateName(),
            'postal_code' => $this->postal_code,
            'country' => $this->country,
            'gstin' => $this->gstin,
            'is_default_shipping' => $this->is_default_shipping,
            'is_default_billing' => $this->is_default_billing,
        ];
    }
}
