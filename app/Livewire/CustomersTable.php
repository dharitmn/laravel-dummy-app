<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Modules\Customer\Enums\CustomerStatus;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Repositories\CustomerRepository;
use App\Modules\Customer\Services\CustomerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CustomersTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function delete(int $customerId, CustomerService $service): void
    {
        $customer = Customer::query()->findOrFail($customerId);

        $this->authorize('delete', $customer);

        $service->delete($customer);

        session()->flash('success', 'Customer deleted.');
        $this->redirectRoute('customers.index', navigate: false);
    }

    /** Runs on every request, including actions: retired CRM pages answer 404 (D1). */
    public function boot(): void
    {
        abort_unless(config('crm.web_enabled'), 404);
    }

    public function render(CustomerRepository $customers)
    {
        return view('livewire.customers-table', [
            'customers' => $customers->search($this->search ?: null, $this->status ?: null),
            'statuses' => CustomerStatus::options(),
        ]);
    }
}
