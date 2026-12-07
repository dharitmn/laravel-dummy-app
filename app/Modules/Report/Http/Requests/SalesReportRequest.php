<?php

declare(strict_types=1);

namespace App\Modules\Report\Http\Requests;

use App\Modules\Report\Services\SalesReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A report period in whole days (shop.timezone). Defaults to the current month so far.
 * Needs reports.view (decision A20).
 */
class SalesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reports.view');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->to()->lessThan($this->from())) {
                $validator->errors()->add('to', 'The end date must be on or after the start date.');
            } elseif ($this->from()->diffInDays($this->to()) >= SalesReportService::MAX_DAYS) {
                $validator->errors()->add('to', 'A report can cover at most '.SalesReportService::MAX_DAYS.' days.');
            }
        }];
    }

    public function from(): CarbonImmutable
    {
        return $this->input('from')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->input('from'), config('shop.timezone'))->startOfDay()
            : CarbonImmutable::now(config('shop.timezone'))->startOfMonth();
    }

    public function to(): CarbonImmutable
    {
        return $this->input('to')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->input('to'), config('shop.timezone'))->startOfDay()
            : CarbonImmutable::now(config('shop.timezone'))->startOfDay();
    }
}
