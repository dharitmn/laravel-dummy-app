<x-app-layout title="Stock movements">
    <p class="mb-4 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Every change to stock, newest first. Entries are permanent: to undo a mistake, record a correcting adjustment.
    </p>
    @livewire('inventory.stock-movements-table')
</x-app-layout>
