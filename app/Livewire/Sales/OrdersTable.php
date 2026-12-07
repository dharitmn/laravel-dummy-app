<?php

declare(strict_types=1);

namespace App\Livewire\Sales;

use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderSearch;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class OrdersTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url(as: 'payment')]
    public string $paymentStatus = '';

    #[Url(as: 'method')]
    public string $paymentMethod = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'paymentStatus', 'paymentMethod'], true)) {
            $this->resetPage();
        }
    }

    public function render(OrderSearch $orders)
    {
        $this->authorize('viewAny', Order::class);

        // Ignore values that are not real filters (for example a hand-edited URL).
        $filters = [
            'search' => mb_substr($this->search, 0, 100) ?: null,
            'status' => OrderStatus::tryFrom($this->status)?->value,
            'payment_status' => PaymentStatus::tryFrom($this->paymentStatus)?->value,
            'payment_method' => in_array($this->paymentMethod, ['cod', 'online'], true) ? $this->paymentMethod : null,
        ];

        return view('livewire.sales.orders-table', [
            'orders' => $orders->query($filters)->with('shopper')->withCount('items')->paginate(20),
            'statuses' => OrderStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
        ]);
    }
}
