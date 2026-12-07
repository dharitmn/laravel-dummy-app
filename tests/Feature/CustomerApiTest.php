<?php

namespace Tests\Feature;

use App\Modules\Customer\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_admin_can_list_customers_with_pagination_meta(): void
    {
        $admin = $this->admin();
        Customer::factory(3)->create();

        $this->actingAsStaffToken($admin)
            ->getJson('/api/v1/admin/customers')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_search_filters_customers_by_name(): void
    {
        $admin = $this->admin();
        Customer::factory()->create(['name' => 'Globex Corporation']);
        Customer::factory()->create(['name' => 'Initech']);

        $this->actingAsStaffToken($admin)
            ->getJson('/api/v1/admin/customers?search=Globex')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Globex Corporation');
    }

    public function test_admin_can_create_customer(): void
    {
        $admin = $this->admin();

        $response = $this->actingAsStaffToken($admin)->postJson('/api/v1/admin/customers', [
            'name' => 'Acme Inc',
            'email' => 'contact@acme.test',
            'status' => 'lead',
        ]);

        $response->assertCreated()->assertJsonPath('data.name', 'Acme Inc');

        $this->assertDatabaseHas('customers', [
            'name' => 'Acme Inc',
            'created_by' => $admin->id,
        ]);
    }

    public function test_validation_rejects_missing_name(): void
    {
        $this->actingAsStaffToken($this->admin())
            ->postJson('/api/v1/admin/customers', ['status' => 'lead'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_staff_cannot_create_customers(): void
    {
        $this->actingAsStaffToken($this->staff())
            ->postJson('/api/v1/admin/customers', [
                'name' => 'Should Fail',
                'status' => 'lead',
            ])->assertForbidden();
    }

    public function test_customer_is_addressed_by_uuid(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create();

        $this->actingAsStaffToken($admin)
            ->getJson("/api/v1/admin/customers/{$customer->uuid}")
            ->assertOk()
            ->assertJsonPath('data.uuid', $customer->uuid);

        // Numeric ids are not valid API identifiers.
        $this->actingAsStaffToken($admin)
            ->getJson("/api/v1/admin/customers/{$customer->id}")
            ->assertNotFound();
    }

    public function test_admin_can_update_and_soft_delete_customer(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create(['status' => 'lead']);

        $this->actingAsStaffToken($admin)
            ->putJson("/api/v1/admin/customers/{$customer->uuid}", [
                'name' => $customer->name,
                'status' => 'active',
            ])->assertOk()->assertJsonPath('data.status', 'active');

        $this->actingAsStaffToken($admin)
            ->deleteJson("/api/v1/admin/customers/{$customer->uuid}")
            ->assertOk();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }
}
