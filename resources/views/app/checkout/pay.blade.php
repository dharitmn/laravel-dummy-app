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
<x-app-shell title="Payment" :nav="false">
    <div class="py-8 text-center">
        <p class="text-sm text-gray-600">Order {{ $intent['order_number'] }}</p>
        <p class="mt-2 text-3xl font-semibold">₹{{ number_format($intent['amount'] / 100, 2) }}</p>
        @if ($intent['pay_by'])
            <p class="mt-2 text-sm text-gray-600">Your items are held until {{ \Illuminate\Support\Carbon::parse($intent['pay_by'])->timezone(config('shop.timezone'))->format('j M, g:i a') }}.</p>
        @endif

        {{-- The gateway's answer is sent to the server, which checks it with Razorpay. --}}
        <form id="verify-form" method="POST" action="{{ route('app.checkout.verify', $intent['order_id']) }}">
            @csrf
            <input type="hidden" name="razorpay_order_id">
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature">
        </form>

        @if ($intent['gateway'] === 'razorpay')
            <button id="pay-button" type="button" class="mt-8 w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Pay now</button>
            <p id="pay-error" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
        @else
            <p class="mt-8 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Online payments are in test mode ({{ $intent['gateway'] }} gateway), so no payment window opens.</p>
        @endif

        <a href="{{ route('app.orders.show', $intent['order_id']) }}" class="mt-4 inline-block text-sm font-medium text-indigo-600">View order</a>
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
</x-app-shell>
