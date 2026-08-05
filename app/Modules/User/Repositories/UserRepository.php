<?php

declare(strict_types=1);

namespace App\Modules\User\Repositories;

use App\Models\User;
use App\Modules\Shared\Repositories\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserRepository extends BaseRepository
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    /**
     * Paginated listing with search + role/status filters.
     */
    public function search(?string $term = null, ?string $role = null, ?bool $active = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()
            ->with('roles')
            ->when(filled($term), function (Builder $query) use ($term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when(filled($role), fn (Builder $query) => $query->role($role))
            ->when($active !== null, fn (Builder $query) => $query->where('is_active', $active))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }
}
