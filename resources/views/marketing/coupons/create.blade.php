<x-app-layout title="New coupon">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('coupons.store') }}">
            @csrf
            @include('marketing.coupons._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('coupons.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Create coupon</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
