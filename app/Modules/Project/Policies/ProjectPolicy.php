<?php

declare(strict_types=1);

namespace App\Modules\Project\Policies;

use App\Models\User;
use App\Modules\Project\Models\Project;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        return $user->can('projects.view');
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        // Staff may only update projects assigned to them.
        return $user->can('projects.update')
            && ($user->hasAnyRole(['admin', 'manager']) || $project->assigned_to === $user->id);
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('projects.delete');
    }
}
