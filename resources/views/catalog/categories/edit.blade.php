<x-app-layout :title="'Edit '.$category->name">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('catalog.categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('catalog.categories._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('catalog.categories.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
