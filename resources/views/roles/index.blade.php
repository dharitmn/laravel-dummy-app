<x-app-layout title="Roles & permissions">
    <div class="mb-4 flex justify-end">
        @can('roles.create')
            <a href="{{ route('roles.create') }}"><x-button type="button">New role</x-button></a>
        @endcan
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            <x-card>
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-base font-semibold capitalize text-gray-900 dark:text-gray-100">{{ $role->name }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $role->users_count }} {{ str('user')->plural($role->users_count) }}</p>
                    </div>
                    <div class="flex gap-2">
                        @can('update', $role)
                            <a href="{{ route('roles.edit', $role) }}" class="text-sm text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                        @endcan
                        @can('delete', $role)
                            <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Delete role {{ $role->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:text-red-500 dark:text-red-400">Delete</button>
                            </form>
                        @endcan
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-1">
                    @forelse ($role->permissions->take(8) as $permission)
                        <x-badge>{{ $permission->name }}</x-badge>
                    @empty
                        <span class="text-sm text-gray-400">No permissions</span>
                    @endforelse
                    @if ($role->permissions->count() > 8)
                        <x-badge color="indigo">+{{ $role->permissions->count() - 8 }} more</x-badge>
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>
</x-app-layout>
