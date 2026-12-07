<x-app-layout title="New attribute">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('catalog.attributes.store') }}">
            @csrf
            @include('catalog.attributes._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('catalog.attributes.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create attribute</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
