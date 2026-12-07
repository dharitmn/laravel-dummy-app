<?php

declare(strict_types=1);

namespace App\Livewire\Sales;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Order\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ShoppersTable extends Component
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

    public function render()
    {
        $this->authorize('viewAny', ShopperAccount::class);

        $term = trim(mb_substr($this->search, 0, 100));

        $shoppers = ShopperAccount::query()
            ->addSelect(['orders_count' => Order::query()->selectRaw('count(*)')->whereColumn('shopper_account_id', 'shopper_accounts.id')])
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->when($this->status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(20);

        return view('livewire.sales.shoppers-table', ['shoppers' => $shoppers]);
    }
}
