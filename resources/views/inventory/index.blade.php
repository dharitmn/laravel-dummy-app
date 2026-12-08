<x-app-layout title="Stock levels">
    <p class="mb-4 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Stock in {{ $warehouse->name }}. <strong>Available</strong> is stock on hand minus units reserved for orders awaiting payment;
        it is what customers can still buy. A low-stock alert is sent when available stock falls to the threshold.
    </p>
    @livewire('inventory.stock-levels-table')
</x-app-layout>
