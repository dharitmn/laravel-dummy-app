<x-app-layout title="New HSN code">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('catalog.hsn-codes.store') }}">
            @csrf
            @include('catalog.hsn-codes._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('catalog.hsn-codes.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create HSN code</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
