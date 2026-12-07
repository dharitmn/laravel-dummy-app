<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\RolePermission\Enums\StaffRole;
use App\Modules\User\Http\Requests\StoreUserRequest;
use App\Modules\User\Http\Requests\UpdateUserRequest;
use App\Modules\User\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected UserService $userService)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('users.index');
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', ['roles' => $this->assignableRoles()]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->validated());

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $user->load('roles'),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update($user, $request->validated());

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->userService->delete($user);

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    /**
     * Role names the current user may grant; super-admin only for super-admins.
     */
    protected function assignableRoles(): Collection
    {
        $roles = Role::query()->orderBy('name')->pluck('name');

        return auth()->user()->hasRole(StaffRole::SuperAdmin->value)
            ? $roles
            : $roles->reject(fn (string $name) => $name === StaffRole::SuperAdmin->value)->values();
    }
}
