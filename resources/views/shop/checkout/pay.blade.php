@php
    $options = [
        'key' => $intent['key_id'],
        'amount' => $intent['amount'],
        'currency' => $intent['currency'],
        'order_id' => $intent['gateway_order_id'],
        'name' => config('app.name'),
        'description' => 'Order '.$intent['order_number'],
        'prefill' => array_filter($intent['prefill']),
    ];
@endphp

<x-shop-layout title="Pay for your order" :noindex="true">
    <div class="mx-auto max-w-lg px-4 py-12 text-center sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Pay for order {{ $intent['order_number'] }}</h1>
        <p class="mt-2 text-3xl font-semibold">₹{{ number_format($intent['amount'] / 100, 2) }}</p>
        @if ($intent['pay_by'])
            <p class="mt-2 text-sm text-gray-600">
                Your items are held until {{ \Illuminate\Support\Carbon::parse($intent['pay_by'])->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}.
                If you don't pay by then, the order is cancelled.
            </p>
        @endif

        {{-- The gateway's result is posted here and verified on the server with the gateway. --}}
        <form id="verify-form" method="POST" action="{{ route('shop.checkout.verify', $order->uuid) }}">
            @csrf
            <input type="hidden" name="razorpay_order_id">
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature">
        </form>

        @if ($intent['gateway'] === 'razorpay')
            <button id="pay-button" type="button" class="mt-8 w-full rounded-md bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500">
                Pay now
            </button>
            <p id="pay-error" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
        @else
            <p class="mt-8 rounded-md bg-amber-50 p-3 text-sm text-amber-800">
                Online payments are in test mode on this site ({{ $intent['gateway'] }} gateway), so no payment window opens here.
            </p>
        @endif

        <a href="{{ route('shop.checkout.complete', $order->uuid) }}" class="mt-4 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500">View order</a>
    </div>

    @if ($intent['gateway'] === 'razorpay')
        @push('scripts')
            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <script>
                (function () {
                    const form = document.getElementById('verify-form');
                    const error = document.getElementById('pay-error');
                    const options = @js($options);
                    options.handler = function (response) {
                        form.razorpay_order_id.value = response.razorpay_order_id;
                        form.razorpay_payment_id.value = response.razorpay_payment_id;
                        form.razorpay_signature.value = response.razorpay_signature;
                        form.submit();
                    };
                    options.modal = { ondismiss: function () { error.textContent = 'Payment window closed. You can try again.'; error.classList.remove('hidden'); } };

                    document.getElementById('pay-button').addEventListener('click', function () {
                        error.classList.add('hidden');
                        const checkout = new Razorpay(options);
                        checkout.on('payment.failed', function (response) {
                            error.textContent = (response.error && response.error.description) || 'The payment did not go through. You can try again.';
                            error.classList.remove('hidden');
                        });
                        checkout.open();
                    });
                })();
            </script>
        @endpush
    @endif
</x-shop-layout>
