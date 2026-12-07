<div>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="w-full max-w-xs">
            <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search product or SKU…" aria-label="Search product or SKU" />
        </div>
        <x-select wire:model.live="type" class="max-w-48" aria-label="Movement type">
            <option value="">All types</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </x-select>
        @if ($variant !== '')
            <button type="button" wire:click="clearVariant" class="text-sm text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                Showing one variant · show all
            </button>
        @endif
    </div>

    @if ($movements->count() === 0)
        <x-empty-state title="No stock movements" description="Stock changes are listed here once stock is adjusted." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Change</th>
                        <th class="px-4 py-3 text-right">On hand after</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($movements as $movement)
                        <tr wire:key="movement-{{ $movement->id }}" class="text-gray-700 dark:text-gray-200">
                            <td class="px-4 py-3 whitespace-nowrap" title="{{ $movement->created_at }}">{{ $movement->created_at?->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">
                                @if ($movement->variant && ! $movement->variant->trashed())
                                    <a href="{{ route('inventory.variants.show', $movement->variant_id) }}" class="font-medium hover:text-indigo-600 dark:hover:text-indigo-400">{{ $movement->variant->product?->name }}</a>
                                @else
                                    <span class="font-medium">{{ $movement->variant?->product?->name }}</span> <span class="text-xs text-gray-400">(deleted)</span>
                                @endif
                                <span class="block text-xs text-gray-500 dark:text-gray-400"><span class="font-mono whitespace-nowrap">{{ $movement->variant?->sku }}</span> · {{ $movement->variant?->label() }}</span>
                            </td>
                            <td class="px-4 py-3"><x-badge :color="$movement->type->color()">{{ $movement->type->label() }}</x-badge></td>
                            <td class="px-4 py-3 text-right font-semibold {{ $movement->quantity < 0 ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                            <td class="px-4 py-3 text-right">{{ $movement->on_hand_after }}</td>
                            <td class="px-4 py-3">
                                {{ $movement->reason?->label() ?? '—' }}
                                @if ($movement->note)<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $movement->note }}</span>@endif
                            </td>
                            <td class="px-4 py-3">{{ $movement->user?->name ?? 'System' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $movements->links() }}</div>
    @endif
</div>
