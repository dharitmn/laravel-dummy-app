<?php

declare(strict_types=1);

namespace App\Modules\RolePermission\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\RolePermission\Http\Requests\StoreRoleRequest;
use App\Modules\RolePermission\Http\Requests\UpdateRoleRequest;
use App\Modules\RolePermission\Http\Resources\RoleResource;
use App\Modules\RolePermission\Services\RoleService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use ApiResponses, AuthorizesRequests;

    public function __construct(protected RoleService $roleService)
    {
    }

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::withCount('users')->with('permissions')->orderBy('name')->get();

        return $this->success(RoleResource::collection($roles));
    }

    public function permissions(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        return $this->success(Permission::orderBy('name')->pluck('name'));
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roleService->create($request->validated());

        return $this->created(new RoleResource($role->load('permissions')));
    }

    public function show(Role $role): JsonResponse
    {
        $this->authorize('view', $role);

        return $this->success(new RoleResource($role->load('permissions')->loadCount('users')));
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->roleService->update($role, $request->validated());

        return $this->success(new RoleResource($role->load('permissions')), 'Role updated.');
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->authorize('delete', $role);

        $this->roleService->delete($role);

        return $this->noContent('Role deleted.');
    }
}
