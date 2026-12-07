<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Exceptions\CatalogRuleViolation;
use App\Modules\Catalog\Models\HsnCode;

/**
 * HSN/SAC codes and their GST rates (D6). A rate change applies to future orders only:
 * orders store a snapshot of the rate on each line (Phase 4).
 */
class HsnCodeService
{
    public function create(array $data): HsnCode
    {
        return HsnCode::query()->create($data);
    }

    public function update(HsnCode $hsnCode, array $data): HsnCode
    {
        $hsnCode->update($data);

        return $hsnCode;
    }

    public function delete(HsnCode $hsnCode): void
    {
        $used = $hsnCode->products()->withTrashed()->count();

        if ($used > 0) {
            throw new CatalogRuleViolation(
                "HSN code {$hsnCode->code} is used by {$used} ".str('product')->plural($used).'. Deactivate it instead.'
            );
        }

        $hsnCode->delete();
    }
}
