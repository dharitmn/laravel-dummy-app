<?php

declare(strict_types=1);

namespace App\Modules\Project\Repositories;

use App\Modules\Project\Models\Project;
use App\Modules\Shared\Repositories\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProjectRepository extends BaseRepository
{
    public function __construct(Project $model)
    {
        parent::__construct($model);
    }

    public function search(
        ?string $term = null,
        ?string $status = null,
        ?string $priority = null,
        ?int $customerId = null,
        ?int $assignedTo = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return $this->query()
            ->with(['customer:id,uuid,name', 'assignee:id,uuid,name'])
            ->search($term)
            ->when(filled($status), fn (Builder $query) => $query->where('status', $status))
            ->when(filled($priority), fn (Builder $query) => $query->where('priority', $priority))
            ->when($customerId !== null, fn (Builder $query) => $query->where('customer_id', $customerId))
            ->when($assignedTo !== null, fn (Builder $query) => $query->where('assigned_to', $assignedTo))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }
}
