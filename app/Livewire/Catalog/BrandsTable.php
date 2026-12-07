<?php

declare(strict_types=1);

namespace App\Livewire\Catalog;

use App\Modules\Catalog\Models\Brand;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BrandsTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Brand::class);

        return view('livewire.catalog.brands-table', [
            'brands' => Brand::query()
                ->withCount('products')
                ->search($this->search ?: null)
                ->orderBy('name')
                ->paginate(25),
        ]);
    }
}
