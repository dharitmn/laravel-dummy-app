{{-- $available and $threshold are integers. --}}
@php($stockStatus = \App\Modules\Inventory\Services\StockService::status($available, $threshold))
@if ($stockStatus === \App\Modules\Inventory\Services\StockService::STATUS_OUT)
    <x-badge color="red">Out of stock</x-badge>
@elseif ($stockStatus === \App\Modules\Inventory\Services\StockService::STATUS_LOW)
    <x-badge color="yellow">Low stock</x-badge>
@else
    <x-badge color="green">In stock</x-badge>
@endif
