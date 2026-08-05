<x-app-layout title="Edit customer">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')
            @include('customers._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('customers.show', $customer) }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
