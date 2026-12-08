<x-app-shell title="Order placed" tab="account">
    <div class="py-8 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-3xl text-green-700">✓</div>
        <h2 class="mt-4 text-xl font-semibold">Thank you!</h2>
        <p class="mt-2 text-gray-600">Order {{ $order['number'] }} · {{ $order['status_label'] }}</p>
        <p class="mt-1 text-lg font-semibold">₹{{ number_format((float) $order['grand_total'], 2) }}</p>
        @if ($order['status'] === 'pending_payment')
            <a href="{{ route('app.checkout.pay', $order['id']) }}" class="mt-6 block rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Pay now</a>
        @endif
        <a href="{{ route('app.orders.show', $order['id']) }}" class="mt-3 block rounded-lg border border-gray-300 bg-white px-4 py-3 font-semibold">View order</a>
        <a href="{{ route('app.home') }}" class="mt-3 block text-sm font-medium text-indigo-600">Continue shopping</a>
    </div>
</x-app-shell>
