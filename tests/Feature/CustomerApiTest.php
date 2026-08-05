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

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/customers')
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

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/customers?search=Globex')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Globex Corporation');
    }

    public function test_admin_can_create_customer(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/customers', [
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
        $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/v1/customers', ['status' => 'lead'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_staff_cannot_create_customers(): void
    {
        $this->actingAs($this->staff(), 'sanctum')
            ->postJson('/api/v1/customers', [
                'name' => 'Should Fail',
                'status' => 'lead',
            ])->assertForbidden();
    }

    public function test_customer_is_addressed_by_uuid(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/customers/{$customer->uuid}")
            ->assertOk()
            ->assertJsonPath('data.uuid', $customer->uuid);

        // Numeric ids are not valid API identifiers.
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/customers/{$customer->id}")
            ->assertNotFound();
    }

    public function test_admin_can_update_and_soft_delete_customer(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create(['status' => 'lead']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/customers/{$customer->uuid}", [
                'name' => $customer->name,
                'status' => 'active',
            ])->assertOk()->assertJsonPath('data.status', 'active');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/customers/{$customer->uuid}")
            ->assertOk();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }
}
