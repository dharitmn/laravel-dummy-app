<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Services;

use App\Modules\Marketing\Models\Banner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Home-screen banners. Images live on the catalog image disk (public).
 */
class BannerService
{
    /** At most this many banners are sent to the storefront and the app. */
    public const LIVE_LIMIT = 10;

    /**
     * @return Collection<int, Banner>
     */
    public function live(): Collection
    {
        return Banner::query()->live()->limit(self::LIVE_LIMIT)->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, UploadedFile $image): Banner
    {
        return Banner::query()->create([...$data, 'image_path' => $this->storeImage($image)]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Banner $banner, array $data, ?UploadedFile $image = null): Banner
    {
        $old = $banner->image_path;

        if ($image !== null) {
            $data['image_path'] = $this->storeImage($image);
        }

        $banner->update($data);

        if ($image !== null) {
            Storage::disk(config('catalog.image_disk'))->delete($old);
        }

        return $banner;
    }

    public function delete(Banner $banner): void
    {
        $banner->delete();
        Storage::disk(config('catalog.image_disk'))->delete($banner->image_path);
    }

    private function storeImage(UploadedFile $image): string
    {
        return $image->store('marketing/banners', config('catalog.image_disk'));
    }
}
