@php($tz = config('shop.timezone'))
<x-app-layout title="Banners">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
            Banners appear at the top of the storefront and app home screens, lowest position first, while they are active and inside their dates.
        </p>
        @can('create', \App\Modules\Marketing\Models\Banner::class)
            <a href="{{ route('banners.create') }}"><x-button type="button">New banner</x-button></a>
        @endcan
    </div>

    @if ($banners->isEmpty())
        <x-empty-state title="No banners yet" description="Add a banner to promote a sale, a category or a product." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Banner</th>
                        <th class="px-4 py-3">Link</th>
                        <th class="px-4 py-3">Dates</th>
                        <th class="px-4 py-3 text-right">Position</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($banners as $banner)
                        <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $banner->imageUrl() }}" alt="" class="h-12 w-24 rounded object-cover">
                                    <div>
                                        <div class="font-medium">{{ $banner->title }}</div>
                                        @if ($banner->subtitle)<div class="text-xs text-gray-500 dark:text-gray-400">{{ $banner->subtitle }}</div>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $banner->link_url ?? '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-xs">
                                {{ $banner->starts_at?->timezone($tz)->format('d M Y, H:i') ?? 'Now' }} → {{ $banner->ends_at?->timezone($tz)->format('d M Y, H:i') ?? 'No end' }}
                            </td>
                            <td class="px-4 py-3 text-right">{{ $banner->position }}</td>
                            <td class="px-4 py-3">
                                @if ($banner->isLive())
                                    <x-badge color="green">Showing</x-badge>
                                @elseif (! $banner->is_active)
                                    <x-badge>Inactive</x-badge>
                                @elseif ($banner->starts_at?->isFuture())
                                    <x-badge color="blue">Scheduled</x-badge>
                                @else
                                    <x-badge color="yellow">Ended</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $banner)
                                        <a href="{{ route('banners.edit', $banner) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $banner)
                                        <form method="POST" action="{{ route('banners.destroy', $banner) }}" onsubmit="return confirm(@js('Delete banner '.$banner->title.'?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-500 dark:text-red-400">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
