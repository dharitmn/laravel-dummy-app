<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests\Concerns;

use App\Modules\RolePermission\Enums\StaffRole;
use Closure;

/**
 * Only a super-admin may grant the super-admin role.
 */
trait GuardsSuperAdminRole
{
    protected function superAdminGrantRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === StaffRole::SuperAdmin->value
                && ! $this->user()?->hasRole(StaffRole::SuperAdmin->value)) {
                $fail('Only a super-admin can grant the super-admin role.');
            }
        };
    }
}
