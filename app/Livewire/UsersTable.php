<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use App\Modules\User\Repositories\UserRepository;
use App\Modules\User\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class UsersTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $role = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $userId, UserService $service): void
    {
        $user = User::query()->findOrFail($userId);

        $this->authorize('delete', $user);

        $service->delete($user);

        session()->flash('success', 'User deleted.');
        $this->redirectRoute('users.index', navigate: false);
    }

    public function render(UserRepository $users)
    {
        return view('livewire.users-table', [
            'users' => $users->search($this->search ?: null, $this->role ?: null),
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }
}
