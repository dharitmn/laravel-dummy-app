<?php

declare(strict_types=1);

namespace App\Modules\Project\Http\Requests;

use App\Modules\Project\Enums\ProjectPriority;
use App\Modules\Project\Enums\ProjectStatus;
use App\Modules\Project\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Project::class);
    }

    /**
     * Mobile/API clients reference customers and assignees by UUID;
     * resolve those to internal ids before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('customer') && ! $this->filled('customer_id')) {
            $this->merge([
                'customer_id' => \App\Modules\Customer\Models\Customer::query()
                    ->where('uuid', $this->input('customer'))->value('id'),
            ]);
        }

        if ($this->filled('assignee') && ! $this->filled('assigned_to')) {
            $this->merge([
                'assigned_to' => \App\Models\User::query()
                    ->where('uuid', $this->input('assignee'))->value('id'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'priority' => ['required', Rule::enum(ProjectPriority::class)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ];
    }
}
