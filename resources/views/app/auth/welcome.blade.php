<x-app-shell :title="config('app.name')" :nav="false">
    <div class="flex min-h-[70vh] flex-col justify-between py-8">
        <div x-data="{ step: 0 }" class="text-center">
            @foreach ([
                ['Shop everything in one place', 'Browse categories, search and filter to find what you need.'],
                ['Prices with GST shown up front', 'Totals, GST and delivery are worked out by the shop before you pay.'],
                ['Pay online or on delivery', 'Pay securely with Razorpay or choose cash on delivery, then track your order.'],
            ] as $i => [$heading, $text])
                <div x-show="step === {{ $i }}" @if ($i > 0) x-cloak @endif>
                    <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-indigo-100 text-3xl font-bold text-indigo-600">{{ $i + 1 }}</div>
                    <h2 class="mt-8 text-2xl font-semibold">{{ $heading }}</h2>
                    <p class="mt-3 text-gray-600">{{ $text }}</p>
                </div>
            @endforeach
            <div class="mt-8 flex justify-center gap-2">
                @foreach (range(0, 2) as $i)
                    <button type="button" @click="step = {{ $i }}" class="h-2 w-2 rounded-full" :class="step === {{ $i }} ? 'bg-indigo-600' : 'bg-gray-300'" aria-label="Step {{ $i + 1 }}"></button>
                @endforeach
            </div>
        </div>
        <div class="space-y-3">
            <form method="POST" action="{{ route('app.welcome.finish') }}">
                @csrf
                <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Start shopping</button>
            </form>
            <a href="{{ route('app.login') }}" class="block w-full rounded-lg border border-gray-300 px-4 py-3 text-center font-semibold">I have an account</a>
        </div>
    </div>
</x-app-shell>
