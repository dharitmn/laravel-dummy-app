<x-app-layout :title="'Edit '.$method->name">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('shipping-methods.update', $method) }}">
            @csrf
            @method('PUT')
            @include('shipping._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('shipping-methods.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
