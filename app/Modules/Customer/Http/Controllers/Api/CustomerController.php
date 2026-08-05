<?php

declare(strict_types=1);

namespace App\Modules\Customer\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Http\Requests\StoreCustomerRequest;
use App\Modules\Customer\Http\Requests\UpdateCustomerRequest;
use App\Modules\Customer\Http\Resources\CustomerResource;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Repositories\CustomerRepository;
use App\Modules\Customer\Services\CustomerService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    use ApiResponses, AuthorizesRequests;

    public function __construct(
        protected CustomerService $customerService,
        protected CustomerRepository $customers,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Customer::class);

        $paginator = $this->customers->search(
            term: $request->string('search')->toString() ?: null,
            status: $request->string('status')->toString() ?: null,
            perPage: min($request->integer('per_page', 15), 100),
        );

        return $this->paginated(CustomerResource::collection($paginator));
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customerService->create($request->validated());

        return $this->created(new CustomerResource($customer));
    }

    public function show(Customer $customer): JsonResponse
    {
        $this->authorize('view', $customer);

        return $this->success(new CustomerResource($customer->loadCount('projects')));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer = $this->customerService->update($customer, $request->validated());

        return $this->success(new CustomerResource($customer), 'Customer updated.');
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->authorize('delete', $customer);

        $this->customerService->delete($customer);

        return $this->noContent('Customer deleted.');
    }
}
