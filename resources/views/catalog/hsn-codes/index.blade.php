<x-app-layout title="HSN codes and GST rates">
    <p class="mb-4 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Every product is linked to an HSN (goods) or SAC (services) code. Checkout reads the GST rate from here.
        A rate change applies to new orders only; past orders keep the rate they were placed with.
    </p>
    @livewire('catalog.hsn-codes-table')
</x-app-layout>
