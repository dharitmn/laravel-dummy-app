<x-app-layout title="New user">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('users.store') }}">
            @csrf
            @include('users._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('users.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create user</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
