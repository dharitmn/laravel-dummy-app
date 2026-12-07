<?php

declare(strict_types=1);

namespace App\Livewire\Inventory;

use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StockMovementsTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    /** Variant id, set by the "Full history" link on a variant's stock page. */
    #[Url]
    public string $variant = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type', 'variant'], true)) {
            $this->resetPage();
        }
    }

    public function clearVariant(): void
    {
        $this->variant = '';
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Inventory::class);

        $movements = StockMovement::query()
            ->with([
                'variant.product' => fn ($query) => $query->withTrashed(),
                'variant.attributeValues.attribute',
                'user:id,name',
                'warehouse:id,name',
            ])
            ->when($this->variant !== '', fn (Builder $query) => $query->where('variant_id', (int) $this->variant))
            ->when($this->type !== '', fn (Builder $query) => $query->where('type', $this->type))
            ->when(trim($this->search) !== '', function (Builder $query) {
                $like = '%'.trim($this->search).'%';

                $query->whereHas('variant', fn (Builder $variant) => $variant->where(fn (Builder $inner) => $inner
                    ->where('sku', 'like', $like)
                    ->orWhereHas('product', fn (Builder $product) => $product->withTrashed()->where('name', 'like', $like))));
            })
            ->latest('id')
            ->paginate(30);

        return view('livewire.inventory.stock-movements-table', [
            'movements' => $movements,
            'types' => StockMovementType::options(),
        ]);
    }
}
