<x-shop-account title="My account">
    <h1 class="text-2xl font-semibold tracking-tight">Hello, {{ $shopper->name }}</h1>
    <p class="mt-1 text-sm text-gray-600">{{ $shopper->email }}</p>

    <section aria-labelledby="recent-heading" class="mt-8">
        <div class="flex items-baseline justify-between">
            <h2 id="recent-heading" class="text-lg font-medium">Recent orders</h2>
            @if ($recentOrders->isNotEmpty())
                <a href="{{ route('shop.account.orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">All orders</a>
            @endif
        </div>
        @if ($recentOrders->isEmpty())
            <p class="mt-3 text-sm text-gray-600">No orders yet. <a href="{{ route('shop.products.index') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Start shopping</a></p>
        @else
            <ul class="mt-3 divide-y divide-gray-200 rounded-lg border border-gray-200">
                @foreach ($recentOrders as $order)
                    <li>
                        <a href="{{ route('shop.account.orders.show', $order->uuid) }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm hover:bg-gray-50">
                            <span class="font-medium">{{ $order->number }}</span>
                            <span class="text-gray-500">{{ $order->placed_at->timezone(config('shop.timezone'))->format('j M Y') }}</span>
                            <x-shop-order-status :status="$order->status->value" :label="$order->status->label()" />
                            <span class="font-medium">₹{{ number_format((float) $order->grand_total, 2) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-shop-account>
