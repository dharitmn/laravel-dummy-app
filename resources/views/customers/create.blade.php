<x-app-layout title="New customer">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('customers.store') }}">
            @csrf
            @include('customers._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('customers.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create customer</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
