<x-app-layout title="New role">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('roles.store') }}">
            @csrf
            @include('roles._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('roles.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create role</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
