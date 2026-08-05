<?php

declare(strict_types=1);

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Repositories\CustomerRepository;

class CustomerService
{
    public function __construct(protected CustomerRepository $customers)
    {
    }

    public function create(array $data): Customer
    {
        $data['created_by'] = auth()->id();

        /** @var Customer $customer */
        $customer = $this->customers->create($data);

        return $customer;
    }

    public function update(Customer $customer, array $data): Customer
    {
        /** @var Customer $updated */
        $updated = $this->customers->update($customer, $data);

        return $updated;
    }

    public function delete(Customer $customer): void
    {
        $this->customers->delete($customer);
    }
}
