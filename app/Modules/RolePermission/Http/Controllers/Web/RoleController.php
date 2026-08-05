<?php

declare(strict_types=1);

namespace App\Modules\RolePermission\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\RolePermission\Http\Requests\StoreRoleRequest;
use App\Modules\RolePermission\Http\Requests\UpdateRoleRequest;
use App\Modules\RolePermission\Services\RoleService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected RoleService $roleService)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        return view('roles.index', [
            'roles' => Role::withCount('users')->with('permissions')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Role::class);

        return view('roles.create', ['permissions' => $this->groupedPermissions()]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->roleService->create($request->validated());

        return redirect()->route('roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role): View
    {
        $this->authorize('update', $role);

        return view('roles.edit', [
            'role' => $role->load('permissions'),
            'permissions' => $this->groupedPermissions(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->roleService->update($role, $request->validated());

        return redirect()->route('roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        $this->roleService->delete($role);

        return redirect()->route('roles.index')->with('success', 'Role deleted.');
    }

    /**
     * Group "resource.action" permission names by resource for the checkbox grid.
     */
    protected function groupedPermissions(): array
    {
        return Permission::orderBy('name')
            ->pluck('name')
            ->groupBy(fn (string $name) => explode('.', $name)[0])
            ->all();
    }
}
