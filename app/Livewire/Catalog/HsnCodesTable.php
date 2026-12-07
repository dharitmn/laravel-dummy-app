<?php

declare(strict_types=1);

namespace App\Livewire\Catalog;

use App\Modules\Catalog\Models\HsnCode;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class HsnCodesTable extends Component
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
        $this->authorize('viewAny', HsnCode::class);

        return view('livewire.catalog.hsn-codes-table', [
            'hsnCodes' => HsnCode::query()
                ->withCount('products')
                ->search($this->search ?: null)
                ->orderBy('code')
                ->paginate(25),
        ]);
    }
}
