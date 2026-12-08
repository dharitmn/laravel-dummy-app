@php($date = fn ($iso) => \Illuminate\Support\Carbon::parse($iso)->timezone(config('shop.timezone'))->format('j M Y'))
<x-app-shell title="My orders" :back="route('app.account')" tab="account" :offline="$offline">
    @forelse ($orders as $order)
        <a href="{{ route('app.orders.show', $order['id']) }}" class="mb-3 block rounded-xl bg-white p-4 ring-1 ring-gray-100">
            <div class="flex items-baseline justify-between">
                <p class="font-medium">{{ $order['number'] }}</p>
                <p class="font-semibold">₹{{ number_format((float) $order['grand_total'], 2) }}</p>
            </div>
            <p class="mt-1 text-sm text-gray-600">{{ $date($order['placed_at']) }} · {{ count($order['items']) }} {{ Str::plural('item', count($order['items'])) }}</p>
            <p class="mt-1 text-sm font-medium text-indigo-700">{{ $order['status_label'] }}</p>
        </a>
    @empty
        <p class="py-16 text-center text-gray-600">You have not placed any orders yet.</p>
    @endforelse

    @if (($meta['last_page'] ?? 1) > 1)
        <div class="mt-4 flex justify-between text-sm">
            @if ($meta['current_page'] > 1)<a href="{{ route('app.orders', ['page' => $meta['current_page'] - 1]) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2">Newer</a>@else<span></span>@endif
            @if ($meta['current_page'] < $meta['last_page'])<a href="{{ route('app.orders', ['page' => $meta['current_page'] + 1]) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2">Older</a>@endif
        </div>
    @endif
</x-app-shell>
