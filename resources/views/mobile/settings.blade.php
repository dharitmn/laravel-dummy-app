<x-mobile-layout title="Settings">
    <div class="mb-4 rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">Appearance</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Switch between light and dark mode</p>
            </div>
            <x-button type="button" variant="secondary" onclick="toggleDarkMode()">Toggle</x-button>
        </div>
    </div>

    @livewire(\App\Livewire\Mobile\DeviceSettings::class)
</x-mobile-layout>
