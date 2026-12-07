<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\HsnCode;
use Illuminate\Validation\Rule;

class StoreHsnCodeRequest extends CatalogRequest
{
    protected array $booleans = ['is_active'];

    public function authorize(): bool
    {
        return $this->user()->can('create', HsnCode::class);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['code' => preg_replace('/\s+/', '', (string) $this->input('code'))]);
    }

    /**
     * The GST rate is any percentage from 0 to 100: slabs change, so none are written
     * in code (D6).
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'regex:'.config('india.hsn_pattern'), Rule::unique('hsn_codes', 'code')->ignore($this->route('hsnCode'))],
            'description' => ['required', 'string', 'max:255'],
            'gst_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'An HSN or SAC code has 2, 4, 6 or 8 digits.'];
    }
}
