<x-app-layout :title="'Edit '.$brand->name">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('catalog.brands.update', $brand) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('catalog.brands._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('catalog.brands.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
