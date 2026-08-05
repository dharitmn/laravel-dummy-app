<x-app-layout title="Edit user">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PUT')
            @include('users._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('users.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
