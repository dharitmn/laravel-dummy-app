<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-1 gap-3">
            <div class="w-full max-w-xs">
                <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search users…" />
            </div>
            <x-select wire:model.live="role" class="max-w-40">
                <option value="">All roles</option>
                @foreach ($roles as $roleName)
                    <option value="{{ $roleName }}">{{ ucfirst($roleName) }}</option>
                @endforeach
            </x-select>
        </div>
        @can('users.create')
            <a href="{{ route('users.create') }}">
                <x-button type="button">New user</x-button>
            </a>
        @endcan
    </div>

    @if ($users->count() === 0)
        <x-empty-state title="No users found" description="Try adjusting the search or filters." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Roles</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($users as $user)
                        <tr wire:key="user-{{ $user->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                            <td class="px-4 py-3">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($user->roles as $userRole)
                                        <x-badge color="indigo">{{ $userRole->name }}</x-badge>
                                    @empty
                                        <span class="text-gray-400">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :color="$user->is_active ? 'green' : 'red'">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $user)
                                        <a href="{{ route('users.edit', $user) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $user)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $user->id }})"
                                            wire:confirm="Delete {{ $user->name }}?"
                                            class="text-red-600 hover:text-red-500 dark:text-red-400"
                                        >Delete</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</div>
