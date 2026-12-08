<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Requests;

use App\Modules\Review\Models\ProductReview;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A shopper's review: POST /api/v1/products/{slug}/reviews and the storefront form.
 * Whether the shopper may review is checked by ReviewService (decision D11).
 */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['title', 'body'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field)) ?: null;
            }
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:'.ProductReview::MIN_RATING.','.ProductReview::MAX_RATING],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
