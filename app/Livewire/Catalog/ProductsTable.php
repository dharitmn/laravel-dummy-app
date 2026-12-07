<?php

declare(strict_types=1);

namespace App\Livewire\Catalog;

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CategoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProductsTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $brand = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'category', 'brand'], true)) {
            $this->resetPage();
        }
    }

    public function render(CategoryService $categories)
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::query()
            ->with(['category', 'brand', 'images' => fn ($query) => $query->limit(1)])
            ->withCount('variants')
            ->withMin('variants', 'price')
            ->withMax('variants', 'price')
            ->search($this->search ?: null)
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->category !== '', fn (Builder $query) => $query->where('category_id', (int) $this->category))
            ->when($this->brand !== '', fn (Builder $query) => $query->where('brand_id', (int) $this->brand))
            ->latest()
            ->paginate(20);

        return view('livewire.catalog.products-table', [
            'products' => $products,
            'statuses' => ProductStatus::options(),
            'categories' => $categories->tree(),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
