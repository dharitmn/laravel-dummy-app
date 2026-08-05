<x-app-layout title="New project">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('projects.store') }}">
            @csrf
            @include('projects._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('projects.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create project</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
