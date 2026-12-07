<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Exceptions\CatalogRuleViolation;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Support\Slug;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BrandService
{
    public function create(array $data, ?UploadedFile $logo = null): Brand
    {
        $data['slug'] = Slug::unique(Brand::class, $data['slug'] ?? $data['name']);
        $data['logo_path'] = $logo ? $this->storeLogo($logo) : null;

        return Brand::query()->create($data);
    }

    public function update(Brand $brand, array $data, ?UploadedFile $logo = null, bool $removeLogo = false): Brand
    {
        $data['slug'] = Slug::unique(Brand::class, $data['slug'] ?? $data['name'], $brand->id);

        if ($logo || $removeLogo) {
            $this->deleteLogo($brand);
            $data['logo_path'] = $logo ? $this->storeLogo($logo) : null;
        }

        $brand->update($data);

        return $brand;
    }

    public function delete(Brand $brand): void
    {
        $used = $brand->products()->withTrashed()->count();

        if ($used > 0) {
            throw new CatalogRuleViolation(
                "{$brand->name} is used by {$used} ".str('product')->plural($used).'. Deactivate it instead.'
            );
        }

        $this->deleteLogo($brand);
        $brand->delete();
    }

    private function storeLogo(UploadedFile $logo): string
    {
        return $logo->store('catalog/brands', config('catalog.image_disk'));
    }

    private function deleteLogo(Brand $brand): void
    {
        if ($brand->logo_path) {
            Storage::disk(config('catalog.image_disk'))->delete($brand->logo_path);
        }
    }
}
