@php
    $money = \App\Modules\Shared\Support\Money::class;
    $tz = config('shop.timezone');
@endphp
<x-app-layout title="Coupons">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
            Customers enter a code at checkout. Discounts apply to the goods subtotal, never to shipping.
            A coupon that has been used cannot be deleted; deactivate it instead.
        </p>
        @can('create', \App\Modules\Marketing\Models\Coupon::class)
            <a href="{{ route('coupons.create') }}"><x-button type="button">New coupon</x-button></a>
        @endcan
    </div>

    @if ($coupons->isEmpty())
        <x-empty-state title="No coupons yet" description="Create a coupon to offer a discount at checkout." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Discount</th>
                        <th class="px-4 py-3">Valid</th>
                        <th class="px-4 py-3 text-right">Used</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($coupons as $coupon)
                        <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3">
                                <div class="font-mono font-medium">{{ $coupon->code }}</div>
                                @if ($coupon->description)<div class="text-xs text-gray-500 dark:text-gray-400">{{ $coupon->description }}</div>@endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($coupon->type === \App\Modules\Marketing\Enums\CouponType::Percent)
                                    {{ $money::percent($coupon->value) }} off @if ($coupon->max_discount)<span class="text-xs text-gray-500">(up to {{ $money::format($coupon->max_discount) }})</span>@endif
                                @else
                                    {{ $money::format($coupon->value) }} off
                                @endif
                                @if ((float) $coupon->min_subtotal > 0)<div class="text-xs text-gray-500">on {{ $money::format($coupon->min_subtotal) }} or more</div>@endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-xs">
                                {{ $coupon->starts_at?->timezone($tz)->format('d M Y, H:i') ?? 'Now' }} → {{ $coupon->ends_at?->timezone($tz)->format('d M Y, H:i') ?? 'No end' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $coupon->usages_count }}@if ($coupon->usage_limit) / {{ $coupon->usage_limit }}@endif</td>
                            <td class="px-4 py-3">
                                @if (! $coupon->is_active)
                                    <x-badge>Inactive</x-badge>
                                @elseif ($coupon->ends_at?->isPast())
                                    <x-badge color="yellow">Expired</x-badge>
                                @elseif ($coupon->starts_at?->isFuture())
                                    <x-badge color="blue">Scheduled</x-badge>
                                @else
                                    <x-badge color="green">Active</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $coupon)
                                        <a href="{{ route('coupons.edit', $coupon) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $coupon)
                                        @if ($coupon->usages_count === 0)
                                            <form method="POST" action="{{ route('coupons.destroy', $coupon) }}" onsubmit="return confirm(@js('Delete coupon '.$coupon->code.'?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-500 dark:text-red-400">Delete</button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $coupons->links() }}</div>
    @endif
</x-app-layout>
