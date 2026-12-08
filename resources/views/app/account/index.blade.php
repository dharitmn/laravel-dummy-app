<x-app-shell title="Account" tab="account">
    <div class="mb-4 rounded-xl bg-white p-4 ring-1 ring-gray-100">
        <p class="font-semibold">{{ $account['name'] ?? '' }}</p>
        <p class="text-sm text-gray-600">{{ $account['email'] ?? '' }}</p>
    </div>
    <ul class="divide-y divide-gray-100 rounded-xl bg-white ring-1 ring-gray-100">
        @foreach ([['app.orders', 'My orders'], ['app.addresses', 'Addresses'], ['app.wishlist', 'Wishlist'], ['app.profile', 'Profile and password']] as [$route, $label])
            <li><a href="{{ route($route) }}" class="flex items-center justify-between px-4 py-3"><span>{{ $label }}</span><span class="text-gray-400">›</span></a></li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('app.logout') }}" class="mt-6">
        @csrf
        <button class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 font-semibold text-red-600">Sign out</button>
    </form>
</x-app-shell>
