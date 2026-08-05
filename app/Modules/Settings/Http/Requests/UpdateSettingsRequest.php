<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        // Reject unknown keys so clients can't invent settings.
        $validator->after(function ($validator) {
            $known = \App\Modules\Settings\Models\Setting::query()->pluck('key')->all();

            foreach (array_keys((array) $this->input('settings', [])) as $key) {
                if (! in_array($key, $known, true)) {
                    $validator->errors()->add("settings.{$key}", 'Unknown setting key.');
                }
            }
        });
    }
}
