<x-shop-account title="Your orders">
    <h1 class="text-2xl font-semibold tracking-tight">Your orders</h1>

    @if ($orders->isEmpty())
        <p class="mt-6 text-sm text-gray-600">No orders yet. <a href="{{ route('shop.products.index') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Start shopping</a></p>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-gray-200">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Order</th>
                        <th scope="col" class="px-4 py-2 font-medium">Placed</th>
                        <th scope="col" class="px-4 py-2 font-medium">Items</th>
                        <th scope="col" class="px-4 py-2 font-medium">Status</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($orders as $order)
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('shop.account.orders.show', $order->uuid) }}" class="font-medium text-indigo-600 hover:text-indigo-500">{{ $order->number }}</a></td>
                            <td class="px-4 py-3 text-gray-600">{{ $order->placed_at->timezone(config('shop.timezone'))->format('j M Y') }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $order->items_count }}</td>
                            <td class="px-4 py-3"><x-shop-order-status :status="$order->status->value" :label="$order->status->label()" /></td>
                            <td class="px-4 py-3 text-right font-medium">₹{{ number_format((float) $order->grand_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-shop-account>
