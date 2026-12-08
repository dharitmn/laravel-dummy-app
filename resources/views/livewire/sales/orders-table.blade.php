@php($money = \App\Modules\Shared\Support\Money::class)
<div>
    <div class="mb-4 flex flex-1 flex-wrap gap-3">
        <div class="w-full max-w-xs">
            <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Order number, name, email or phone…" />
        </div>
        <x-select wire:model.live="status" class="max-w-48">
            <option value="">All statuses</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </x-select>
        <x-select wire:model.live="paymentStatus" class="max-w-48">
            <option value="">Any payment status</option>
            @foreach ($paymentStatuses as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </x-select>
        <x-select wire:model.live="paymentMethod" class="max-w-48">
            <option value="">Online and cash</option>
            <option value="online">Online</option>
            <option value="cod">Cash on delivery</option>
        </x-select>
    </div>

    @if ($orders->count() === 0)
        <x-empty-state title="No orders found" description="Try adjusting the search or filters." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Placed</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3 text-right">Items</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($orders as $order)
                        <tr wire:key="order-{{ $order->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('orders.show', $order) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $order->number }}</a>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $order->placed_at?->timezone(config('shop.timezone'))->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div>{{ $order->shopper?->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $order->shopper?->email }}</div>
                            </td>
                            <td class="px-4 py-3 text-right">{{ $order->items_count }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($order->grand_total) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge>
                                <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">{{ $order->isCashOnDelivery() ? 'Cash' : 'Online' }}</span>
                            </td>
                            <td class="px-4 py-3"><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
</div>
