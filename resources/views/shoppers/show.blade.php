@php
    $money = \App\Modules\Shared\Support\Money::class;
    $tz = config('shop.timezone');
@endphp
<x-app-layout :title="$shopper->name">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <a href="{{ route('shoppers.index') }}" class="text-sm text-gray-500 hover:text-indigo-600 dark:text-gray-400">← Customers</a>
        <x-badge :color="$shopper->is_active ? 'green' : 'gray'">{{ $shopper->is_active ? 'Active' : 'Inactive' }}</x-badge>
        @if ($shopper->trashed())
            <x-badge color="red">Deleted account</x-badge>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card :title="'Orders ('.$orderCount.')'">
                @if ($recentOrders->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">No orders yet.</p>
                @else
                    <div class="-m-4 overflow-x-auto sm:-m-6">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-3">Order</th>
                                    <th class="px-4 py-3">Placed</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="px-4 py-3 font-medium">
                                            @can('view', $order)
                                                <a href="{{ route('orders.show', $order) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $order->number }}</a>
                                            @else
                                                {{ $order->number }}
                                            @endcan
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">{{ $order->placed_at?->timezone($tz)->format('d M Y, H:i') ?? '—' }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($order->grand_total) }}</td>
                                        <td class="px-4 py-3"><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($orderCount > $recentOrders->count())
                        <p class="mt-6 text-xs text-gray-500 dark:text-gray-400">Showing the latest {{ $recentOrders->count() }}.@can('viewAny', \App\Modules\Order\Models\Order::class) <a class="text-indigo-600 hover:underline" href="{{ route('orders.index', ['q' => $shopper->email]) }}">See all orders</a>@endcan</p>
                    @endif
                @endif
            </x-card>

            <x-card title="Addresses">
                @if ($shopper->addresses->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">No saved addresses.</p>
                @else
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($shopper->addresses as $address)
                            <address class="rounded-lg bg-gray-50 p-3 text-sm not-italic text-gray-700 dark:bg-gray-900/40 dark:text-gray-200">
                                <div class="mb-1 flex flex-wrap gap-1">
                                    @if ($address->label)<x-badge>{{ $address->label }}</x-badge>@endif
                                    @if ($address->is_default_shipping)<x-badge color="indigo">Default shipping</x-badge>@endif
                                    @if ($address->is_default_billing)<x-badge color="indigo">Default billing</x-badge>@endif
                                </div>
                                <div class="font-medium">{{ $address->recipient_name }}</div>
                                <div>{{ $address->line1 }}</div>
                                @if ($address->line2)<div>{{ $address->line2 }}</div>@endif
                                <div>{{ $address->city }}, {{ $address->state_code }} {{ $address->postal_code }}</div>
                                <div>{{ $address->phone }}</div>
                                @if ($address->gstin)<div class="mt-1 text-xs">GSTIN {{ $address->gstin }}</div>@endif
                            </address>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <x-card title="Profile">
            <dl class="space-y-2 text-sm text-gray-700 dark:text-gray-200">
                <div><dt class="text-xs text-gray-500">Name</dt><dd>{{ $shopper->name }}</dd></div>
                <div><dt class="text-xs text-gray-500">Email</dt><dd>{{ $shopper->email }} @if ($shopper->email_verified_at)<x-badge color="green">Verified</x-badge>@else<x-badge color="yellow">Not verified</x-badge>@endif</dd></div>
                <div><dt class="text-xs text-gray-500">Phone</dt><dd>{{ $shopper->phone ?? '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Joined</dt><dd>{{ $shopper->created_at?->timezone($tz)->format('d M Y') }}</dd></div>
                <div><dt class="text-xs text-gray-500">Last sign-in</dt><dd>{{ $shopper->last_login_at?->timezone($tz)->format('d M Y, H:i') ?? '—' }}</dd></div>
            </dl>
        </x-card>
    </div>
</x-app-layout>
