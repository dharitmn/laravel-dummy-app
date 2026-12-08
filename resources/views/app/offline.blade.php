<x-app-shell title="Offline" :nav="true">
    <div class="py-16 text-center">
        <p class="text-lg font-semibold">No connection</p>
        <p class="mt-2 text-sm text-gray-600">{{ $message }}</p>
        <a href="{{ url()->current() }}" class="mt-6 inline-block rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white">Try again</a>
    </div>
</x-app-shell>
