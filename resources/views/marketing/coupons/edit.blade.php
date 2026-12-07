<x-app-layout :title="'Edit coupon '.$coupon->code">
    <x-card class="max-w-3xl">
        @if ($coupon->usages_count > 0)
            <p class="mb-4 rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-500/10 dark:text-yellow-400">
                Used {{ $coupon->usages_count }} {{ str('time')->plural($coupon->usages_count) }}. Changes apply to future orders only; placed orders keep their discount.
            </p>
        @endif
        <form method="POST" action="{{ route('coupons.update', $coupon) }}">
            @csrf
            @method('PUT')
            @include('marketing.coupons._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('coupons.index') }}"><x-button type="button" variant="secondary">Cancel</x-button></a>
                <x-button>Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
