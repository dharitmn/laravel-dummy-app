<x-app-layout title="Edit project">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('projects.update', $project) }}">
            @csrf
            @method('PUT')
            @include('projects._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('projects.show', $project) }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
