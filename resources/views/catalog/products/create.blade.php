<x-app-layout title="New product">
    <form method="POST" action="{{ route('catalog.products.store') }}" class="max-w-4xl space-y-6">
        @csrf
        <x-card title="Details">
            @include('catalog.products._details-fields')
        </x-card>

        <x-card title="First variant">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                Every product has at least one variant, which holds its SKU and price. Leave the attributes empty for a
                product without options; you can add more variants after saving.
            </p>
            @include('catalog.products._variant-fields', ['prefix' => 'variant'])
        </x-card>

        <div class="flex justify-end gap-3">
            <a href="{{ route('catalog.products.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
            <x-button>Create draft</x-button>
        </div>
    </form>
</x-app-layout>
