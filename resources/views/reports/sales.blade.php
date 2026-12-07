@php($money = \App\Modules\Shared\Support\Money::class)
<x-app-layout title="Sales report">
    <form method="GET" action="{{ route('reports.sales') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div>
            <x-label for="from" value="From" />
            <div class="mt-1"><x-input id="from" name="from" type="date" :value="request('from', $report['from'])" /></div>
        </div>
        <div>
            <x-label for="to" value="To" />
            <div class="mt-1"><x-input id="to" name="to" type="date" :value="request('to', $report['to'])" /></div>
        </div>
        <x-button type="submit">Show</x-button>
        <span class="text-xs text-gray-500 dark:text-gray-400">Days in {{ $report['timezone'] }}. Up to {{ \App\Modules\Report\Services\SalesReportService::MAX_DAYS }} days.</span>
        <div class="ml-auto flex gap-2">
            <a href="{{ route('reports.sales.daily', ['from' => $report['from'], 'to' => $report['to']]) }}"><x-button type="button" variant="secondary">Daily sales CSV</x-button></a>
            <a href="{{ route('reports.sales.invoices', ['from' => $report['from'], 'to' => $report['to']]) }}"><x-button type="button" variant="secondary">GST invoices CSV</x-button></a>
        </div>
    </form>
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach (['Orders' => $report['totals']['orders'], 'Sales' => $money::format($report['totals']['sales']), 'Refunds' => $money::format($report['totals']['refunds']), 'Net sales' => $money::format($report['totals']['net']), 'Average order' => $money::format($report['totals']['average_order'])] as $label => $value)
            <x-card>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $value }}</p>
            </x-card>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
        Sales are orders placed in the period that were not cancelled and did not fail or wait for payment, including GST and shipping. Refunds are refunds processed in the period.
    </p>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-card :title="'GST on invoices issued ('.$report['gst']['invoices'].')'">
            <div class="-m-4 overflow-x-auto sm:-m-6">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3">Rate</th>
                            <th class="px-4 py-3 text-right">Taxable value</th>
                            <th class="px-4 py-3 text-right">CGST</th>
                            <th class="px-4 py-3 text-right">SGST</th>
                            <th class="px-4 py-3 text-right">IGST</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                        @forelse ($report['gst']['by_rate'] as $row)
                            <tr>
                                <td class="px-4 py-3">{{ $row['label'] }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($row['taxable_value']) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($row['cgst']) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($row['sgst']) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($row['igst']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-3 text-gray-500 dark:text-gray-400">No invoices issued in this period.</td></tr>
                        @endforelse
                        <tr class="font-semibold">
                            <td class="px-4 py-3">Total</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($report['gst']['taxable_value']) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($report['gst']['cgst']) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($report['gst']['sgst']) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($report['gst']['igst']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-6 text-xs text-gray-500 dark:text-gray-400">Invoices are issued when orders ship. Returns after shipping are not netted off here; refunds are in the refunds column.</p>
        </x-card>

        <x-card title="Top products">
            @if ($report['top_products'] === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">No sales in this period.</p>
            @else
                <div class="-m-4 overflow-x-auto sm:-m-6">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3 text-right">Units</th>
                                <th class="px-4 py-3 text-right">Sales</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                            @foreach ($report['top_products'] as $product)
                                <tr>
                                    <td class="px-4 py-3">{{ $product['name'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $product['units'] }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($product['sales']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="By day" class="xl:col-span-2">
            <div class="-m-4 max-h-[32rem] overflow-auto sm:-m-6">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3 text-right">Orders</th>
                            <th class="px-4 py-3 text-right">Sales</th>
                            <th class="px-4 py-3 text-right">Refunds</th>
                            <th class="px-4 py-3 text-right">Net</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                        @foreach (array_reverse($report['days']) as $day)
                            <tr>
                                <td class="px-4 py-2 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D d M Y') }}</td>
                                <td class="px-4 py-2 text-right">{{ $day['orders'] }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">{{ $money::format($day['sales']) }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">{{ $money::format($day['refunds']) }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">{{ $money::format($day['net']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>
