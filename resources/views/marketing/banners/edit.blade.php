<x-app-layout :title="'Edit banner '.$banner->title">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('banners.update', $banner) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('marketing.banners._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('banners.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
