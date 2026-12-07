<x-app-layout title="New shipping method">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('shipping-methods.store') }}">
            @csrf
            @include('shipping._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('shipping-methods.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create shipping method</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
