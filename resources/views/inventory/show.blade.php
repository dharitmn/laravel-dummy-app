@php
    $onHand = $inventory?->on_hand ?? 0;
    $reserved = $inventory?->reserved ?? 0;
    $available = $onHand - $reserved;
    $canAdjust = auth()->user()->can('adjust', \App\Modules\Inventory\Models\Inventory::class);
@endphp
<x-app-layout :title="'Stock: '.$variant->sku">
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        <a href="{{ route('inventory.index') }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Stock levels</a>
        ·
        @can('view', $variant->product)
            <a href="{{ route('catalog.products.edit', $variant->product) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ $variant->product->name }}</a>
        @else
            {{ $variant->product->name }}
        @endcan
        · {{ $variant->label() }} · {{ $warehouse->name }}
        @unless ($variant->is_active) · <x-badge>Inactive variant</x-badge> @endunless
    </p>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">On hand</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $onHand }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">Reserved</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $reserved }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">For orders awaiting payment</p>
        </x-card>
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">Available</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $available }}</p>
            <div class="mt-1">@include('inventory._status-badge', ['available' => $available, 'threshold' => $threshold])</div>
        </x-card>
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">Low-stock threshold</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $threshold }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $inventory?->low_stock_threshold === null ? 'Store default' : 'Set for this variant' }}</p>
        </x-card>
    </div>

    @if ($canAdjust)
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card title="Adjust stock" class="lg:col-span-2">
                <form method="POST" action="{{ route('inventory.variants.adjust', $variant) }}" x-data="{ mode: @js(old('mode', 'add')) }">
                    @csrf
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <x-label for="mode" value="Action *" />
                            <div class="mt-1">
                                <x-select id="mode" name="mode" x-model="mode">
                                    <option value="add">Add stock</option>
                                    <option value="remove">Remove stock</option>
                                    <option value="count">Record a stock count</option>
                                </x-select>
                            </div>
                            <x-input-error :messages="$errors->get('mode')" />
                        </div>
                        <div>
                            <x-label for="quantity">
                                <span x-text="mode === 'count' ? 'Counted quantity *' : 'Quantity *'">Quantity *</span>
                            </x-label>
                            <div class="mt-1"><x-input id="quantity" name="quantity" type="number" step="1" min="0" :value="old('quantity')" required /></div>
                            <x-input-error :messages="$errors->get('quantity')" />
                        </div>
                        <div x-show="mode !== 'count'">
                            <x-label for="reason" value="Reason *" />
                            <div class="mt-1">
                                <x-select id="reason" name="reason">
                                    <option value="">Choose a reason</option>
                                    @foreach ($reasons as $value => $label)
                                        <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <x-input-error :messages="$errors->get('reason')" />
                        </div>
                    </div>
                    <div class="mt-5">
                        <x-label for="note" value="Note" />
                        <div class="mt-1"><x-textarea id="note" name="note" rows="2" maxlength="500" placeholder="Supplier invoice, count sheet, what happened…">{{ old('note') }}</x-textarea></div>
                        <x-input-error :messages="$errors->get('note')" />
                    </div>
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400" x-show="mode === 'count'">
                        A stock count replaces the on-hand quantity with what you counted and records the difference.
                    </p>
                    <div class="mt-5 flex justify-end"><x-button>Save</x-button></div>
                </form>
            </x-card>

            <x-card title="Low-stock threshold">
                <form method="POST" action="{{ route('inventory.variants.threshold', $variant) }}">
                    @csrf
                    @method('PUT')
                    <x-label for="low_stock_threshold" value="Alert when available stock is at or below" />
                    <div class="mt-1">
                        <x-input id="low_stock_threshold" name="low_stock_threshold" type="number" step="1" min="0"
                                 :value="old('low_stock_threshold', $inventory?->low_stock_threshold)" :placeholder="'Store default: '.$defaultThreshold" />
                    </div>
                    <x-input-error :messages="$errors->get('low_stock_threshold')" />
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Leave empty to use the store default ({{ $defaultThreshold }}), set under Settings.</p>
                    <div class="mt-4 flex justify-end"><x-button variant="secondary">Save threshold</x-button></div>
                </form>
            </x-card>
        </div>
    @endif

    <x-card title="Recent movements" class="mt-6">
        @if ($movements->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">No stock movements yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <th class="px-3 py-2">Date</th>
                            <th class="px-3 py-2">Type</th>
                            <th class="px-3 py-2 text-right">Change</th>
                            <th class="px-3 py-2 text-right">On hand after</th>
                            <th class="px-3 py-2">Reason</th>
                            <th class="px-3 py-2">By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach ($movements as $movement)
                            <tr class="text-gray-700 dark:text-gray-200">
                                <td class="px-3 py-2 whitespace-nowrap">{{ $movement->created_at?->format('d M Y, H:i') }}</td>
                                <td class="px-3 py-2"><x-badge :color="$movement->type->color()">{{ $movement->type->label() }}</x-badge></td>
                                <td class="px-3 py-2 text-right font-semibold {{ $movement->quantity < 0 ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                                <td class="px-3 py-2 text-right">{{ $movement->on_hand_after }}</td>
                                <td class="px-3 py-2">
                                    {{ $movement->reason?->label() ?? '—' }}
                                    @if ($movement->note)<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $movement->note }}</span>@endif
                                </td>
                                <td class="px-3 py-2">{{ $movement->user?->name ?? 'System' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 text-sm">
                <a href="{{ route('inventory.movements.index', ['variant' => $variant->id]) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Full history</a>
            </div>
        @endif
    </x-card>
</x-app-layout>
