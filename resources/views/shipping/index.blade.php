<x-app-layout title="Shipping methods">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
            Customers choose one of the active methods at checkout. Charges are flat per order, optionally free above an order value.
        </p>
        @can('create', \App\Modules\Shipping\Models\ShippingMethod::class)
            <a href="{{ route('shipping-methods.create') }}"><x-button type="button">New shipping method</x-button></a>
        @endcan
    </div>

    @if ($methods->isEmpty())
        <x-empty-state title="No shipping methods yet" description="Checkout needs at least one active shipping method." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Method</th>
                        <th class="px-4 py-3 text-right">Charge</th>
                        <th class="px-4 py-3 text-right">Free from</th>
                        <th class="px-4 py-3">Cash on delivery</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($methods as $method)
                        <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $method->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $method->code }}@if ($method->delivery_estimate) · {{ $method->delivery_estimate }}@endif</div>
                            </td>
                            <td class="px-4 py-3 text-right">₹{{ number_format((float) $method->rate, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ $method->free_over_amount !== null ? '₹'.number_format((float) $method->free_over_amount, 2) : '—' }}</td>
                            <td class="px-4 py-3">{{ $method->is_cod_available ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :color="$method->is_active ? 'green' : 'gray'">{{ $method->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $method)
                                        <a href="{{ route('shipping-methods.edit', $method) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $method)
                                        <form method="POST" action="{{ route('shipping-methods.destroy', $method) }}" onsubmit="return confirm(@js('Delete '.$method->name.'? Past orders keep their shipping details.'))">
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
