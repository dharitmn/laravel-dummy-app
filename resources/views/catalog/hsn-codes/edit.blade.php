<x-app-layout :title="'HSN code '.$hsnCode->code">
    <x-card class="max-w-3xl">
        @if ($hsnCode->products_count > 0)
            <p class="mb-5 rounded-md bg-yellow-50 dark:bg-yellow-500/10 p-3 text-sm text-yellow-800 dark:text-yellow-300">
                Used by {{ $hsnCode->products_count }} {{ str('product')->plural($hsnCode->products_count) }}. A new GST rate applies to their future orders.
            </p>
        @endif
        <form method="POST" action="{{ route('catalog.hsn-codes.update', $hsnCode) }}">
            @csrf
            @method('PUT')
            @include('catalog.hsn-codes._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('catalog.hsn-codes.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
