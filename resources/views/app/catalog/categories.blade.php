<x-app-shell title="Shop by category" tab="categories" :offline="$offline">
    <a href="{{ route('app.products') }}" class="mb-3 block rounded-xl bg-indigo-600 px-4 py-3 font-semibold text-white">All products</a>
    <ul class="divide-y divide-gray-100 rounded-xl bg-white ring-1 ring-gray-100">
        @forelse ($categories as $category)
            <li>
                <a href="{{ route('app.categories.show', $category['slug']) }}" class="flex items-center justify-between px-4 py-3">
                    <span class="font-medium">{{ $category['name'] }}</span>
                    <span class="text-gray-400">›</span>
                </a>
                @if ($category['children'] ?? [])
                    <div class="flex flex-wrap gap-2 px-4 pb-3">
                        @foreach ($category['children'] as $child)
                            <a href="{{ route('app.categories.show', $child['slug']) }}" class="rounded-full bg-gray-100 px-3 py-1 text-sm">{{ $child['name'] }}</a>
                        @endforeach
                    </div>
                @endif
            </li>
        @empty
            <li class="px-4 py-8 text-center text-gray-600">No categories yet.</li>
        @endforelse
    </ul>
</x-app-shell>
