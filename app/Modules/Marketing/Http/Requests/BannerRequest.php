<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Requests;

use App\Modules\Marketing\Models\Banner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Create and update a banner. The image is required when creating. Dates are entered in
 * the store's time zone and stored in UTC.
 */
class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $banner = $this->route('banner');

        return $banner instanceof Banner
            ? $this->user()->can('update', $banner)
            : $this->user()->can('create', Banner::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['subtitle', 'link_url', 'starts_at', 'ends_at'] as $key) {
            if (! filled($this->input($key))) {
                $this->merge([$key => null]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => [$this->route('banner') ? 'nullable' : 'required', 'image', 'mimes:'.implode(',', config('catalog.image_mimes')), 'max:'.config('catalog.image_max_kb')],
            // An https address, or a path inside the store such as /products/blue-shirt.
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(https://[^\s]+|/[A-Za-z0-9/_\-?=&.%]*)$#'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...(filled($this->input('starts_at')) ? ['after:starts_at'] : [])],
        ];
    }

    public function messages(): array
    {
        return ['link_url.regex' => 'Use an https:// address or a path that starts with /.'];
    }

    /**
     * @return array<string, mixed>
     */
    public function bannerData(): array
    {
        $data = collect($this->validated())->except('image')->all();
        $zone = config('shop.timezone');

        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = $data[$key] === null ? null : Carbon::parse($data[$key], $zone)->utc();
        }

        return [...$data, 'position' => (int) ($data['position'] ?? 0), 'is_active' => (bool) ($data['is_active'] ?? false)];
    }

    public function uploadedImage(): ?UploadedFile
    {
        $file = $this->file('image');

        return $file instanceof UploadedFile ? $file : null;
    }
}
