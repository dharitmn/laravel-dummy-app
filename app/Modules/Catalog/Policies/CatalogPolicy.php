<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Catalog resources are authorized purely by "<resource>.<action>" permissions from
 * RolePermissionSeeder::CATALOG_PERMISSIONS.
 */
abstract class CatalogPolicy
{
    /** Permission prefix, for example "products". */
    protected string $resource;

    public function viewAny(User $user): bool
    {
        return $user->can("{$this->resource}.view");
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can("{$this->resource}.view");
    }

    public function create(User $user): bool
    {
        return $user->can("{$this->resource}.create");
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can("{$this->resource}.update");
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can("{$this->resource}.delete");
    }
}
