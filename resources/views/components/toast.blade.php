{{-- Session flash toast; auto-dismisses. Livewire ships Alpine on every page. --}}
@if (session('success') || session('error'))
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4000)"
        x-show="show"
        x-transition.opacity.duration.300ms
        x-cloak
        class="fixed bottom-4 right-4 z-50 w-80 rounded-lg p-4 shadow-lg ring-1
            {{ session('success') ? 'bg-green-50 text-green-800 ring-green-600/20 dark:bg-green-900 dark:text-green-100' : 'bg-red-50 text-red-800 ring-red-600/20 dark:bg-red-900 dark:text-red-100' }}"
        role="status"
    >
        <div class="flex items-start justify-between gap-3">
            <p class="text-sm font-medium">{{ session('success') ?? session('error') }}</p>
            <button type="button" class="opacity-60 hover:opacity-100" @click="show = false" aria-label="Dismiss">&times;</button>
        </div>
    </div>
@endif
