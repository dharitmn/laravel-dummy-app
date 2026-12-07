<x-app-layout title="New banner">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('banners.store') }}" enctype="multipart/form-data">
            @csrf
            @include('marketing.banners._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('banners.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create banner</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
