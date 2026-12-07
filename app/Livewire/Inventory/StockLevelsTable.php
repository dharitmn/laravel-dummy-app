<?php

declare(strict_types=1);

namespace App\Livewire\Inventory;

use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockLevelQuery;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StockLevelsTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function render(StockLevelQuery $levels, StockService $stock)
    {
        $this->authorize('viewAny', Inventory::class);

        $query = $levels->query(Warehouse::default())
            ->with(['product:id,name,status', 'attributeValues.attribute']);

        $levels->search($query, $this->search);
        $levels->whereStatus($query, $this->status);

        return view('livewire.inventory.stock-levels-table', [
            'rows' => $query
                ->orderBy('products.name')
                ->orderBy('product_variants.position')
                ->orderBy('product_variants.id')
                ->paginate(25),
            'defaultThreshold' => $stock->defaultThreshold(),
            'statuses' => [
                StockService::STATUS_LOW => 'Low stock',
                StockService::STATUS_OUT => 'Out of stock',
                StockService::STATUS_IN_STOCK => 'In stock',
            ],
        ]);
    }
}
