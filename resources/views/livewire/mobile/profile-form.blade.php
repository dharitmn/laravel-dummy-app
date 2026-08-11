<div class="space-y-4">
    @if ($statusMessage)
        <div class="rounded-md bg-green-50 dark:bg-green-900/40 p-3 text-sm text-green-700 dark:text-green-300">{{ $statusMessage }}</div>
    @endif

    <div class="flex items-center gap-4 rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        @if ($user['avatar_url'] ?? null)
            <img src="{{ $user['avatar_url'] }}" alt="Avatar" class="h-16 w-16 rounded-full object-cover">
        @else
            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900 text-xl font-medium text-indigo-700 dark:text-indigo-300">
                {{ str($user['name'] ?? '?')->substr(0, 1)->upper() }}
            </span>
        @endif
        <div>
            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user['name'] ?? '' }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user['email'] ?? '' }}</p>
            <button type="button" wire:click="takeAvatarPhoto" class="mt-1 text-sm font-medium text-indigo-600 dark:text-indigo-400">
                📷 Take new avatar photo
            </button>
        </div>
    </div>

    <form wire:submit="save" class="space-y-4 rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <div>
            <x-label for="m-name" value="Name" />
            <div class="mt-1"><x-input id="m-name" wire:model="name" required /></div>
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-label for="m-email" value="Email" />
            <div class="mt-1"><x-input id="m-email" wire:model="email" type="email" required /></div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="m-phone" value="Phone" />
            <div class="mt-1"><x-input id="m-phone" wire:model="phone" /></div>
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <x-button class="w-full py-3">
            <span wire:loading.remove wire:target="save">Save profile</span>
            <span wire:loading wire:target="save">Saving…</span>
        </x-button>
    </form>
</div>
