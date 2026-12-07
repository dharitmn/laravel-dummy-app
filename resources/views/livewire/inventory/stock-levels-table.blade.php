<div>
    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-1 flex-wrap gap-3">
            <div class="w-full max-w-xs">
                <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search product or SKU…" aria-label="Search product or SKU" />
            </div>
            <x-select wire:model.live="status" class="max-w-48" aria-label="Stock status">
                <option value="">All stock levels</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        <a href="{{ route('inventory.movements.index') }}"><x-button type="button" variant="secondary">Stock movements</x-button></a>
    </div>

    @if ($rows->count() === 0)
        <x-empty-state title="No variants found" description="Try another search or stock level. Variants appear here as soon as products are created." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">SKU</th>
                        <th class="px-4 py-3 text-right">On hand</th>
                        <th class="px-4 py-3 text-right">Reserved</th>
                        <th class="px-4 py-3 text-right">Available</th>
                        <th class="px-4 py-3 text-right">Threshold</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($rows as $row)
                        @php
                            $available = (int) $row->stock_on_hand - (int) $row->stock_reserved;
                            $threshold = $row->stock_threshold !== null ? (int) $row->stock_threshold : $defaultThreshold;
                        @endphp
                        <tr wire:key="stock-{{ $row->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3">
                                <span class="font-medium">{{ $row->product->name }}</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">
                                    {{ $row->label() }}
                                    @unless ($row->is_active) · inactive variant @endunless
                                    @unless ($row->product->isPublished()) · {{ strtolower($row->product->status->label()) }} @endunless
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono">{{ $row->sku }}</td>
                            <td class="px-4 py-3 text-right">{{ (int) $row->stock_on_hand }}</td>
                            <td class="px-4 py-3 text-right">{{ (int) $row->stock_reserved }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ $available }}</td>
                            <td class="px-4 py-3 text-right">
                                {{ $threshold }}@if ($row->stock_threshold === null)<span class="text-xs text-gray-400" title="Store default"> (default)</span>@endif
                            </td>
                            <td class="px-4 py-3">@include('inventory._status-badge', ['available' => $available, 'threshold' => $threshold])</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('inventory.variants.show', $row->id) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                    @can('adjust', \App\Modules\Inventory\Models\Inventory::class) Adjust @else View @endcan
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif
</div>
