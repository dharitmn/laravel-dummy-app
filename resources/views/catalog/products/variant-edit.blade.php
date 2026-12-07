<x-app-layout :title="'Variant '.$variant->sku">
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        Product: <a href="{{ route('catalog.products.edit', $product) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ $product->name }}</a>
    </p>
    <x-card class="max-w-4xl">
        <form method="POST" action="{{ route('catalog.products.variants.update', [$product, $variant]) }}">
            @csrf
            @method('PUT')
            @include('catalog.products._variant-fields')
            <div class="mt-5">
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $variant->is_active)" />
                    Active (inactive variants cannot be bought)
                </label>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('catalog.products.edit', $product) }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save variant</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
