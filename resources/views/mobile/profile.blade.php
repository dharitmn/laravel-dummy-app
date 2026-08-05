<x-mobile-layout title="Profile">
    @livewire(\App\Livewire\Mobile\ProfileForm::class)

    <form method="POST" action="{{ route('mobile.logout') }}" class="mt-6">
        @csrf
        <x-button variant="secondary" class="w-full py-3">Log out</x-button>
    </form>
</x-mobile-layout>
