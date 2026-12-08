<?php

namespace Tests\Feature\Dashboard;

use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * The dashboard shows CRM data only to users who may see customers and projects.
 * The commerce roles hold dashboard.view without any CRM permission.
 */
class DashboardVisibilityTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $customer = Customer::factory()->create(['name' => 'Secret Customer Ltd']);
        $this->project = Project::factory()->create([
            'customer_id' => $customer->id,
            'name' => 'Secret Project',
            'status' => 'in_progress',
            'due_date' => now()->addDays(3),
        ]);
    }

    public function test_a_product_manager_sees_no_crm_data_on_the_web_dashboard(): void
    {
        $this->actingAs($this->productManager())->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('Secret Project')
            ->assertDontSee('Secret Customer Ltd')
            ->assertDontSee('Upcoming deadlines')
            ->assertSee('New product');
    }

    public function test_a_product_manager_gets_no_crm_data_from_the_staff_api(): void
    {
        $this->actingAsStaffToken($this->productManager())
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.customers_total', null)
            ->assertJsonPath('data.stats.projects_total', null)
            ->assertJsonPath('data.stats.projects_by_status', [])
            ->assertJsonPath('data.upcoming_deadlines', []);
    }

    public function test_crm_staff_still_see_their_dashboard(): void
    {
        $this->actingAs($this->staff())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Secret Project')
            ->assertSee('Upcoming deadlines');

        $this->actingAsStaffToken($this->staff())
            ->getJson('/api/v1/admin/dashboard')
            ->assertJsonPath('data.stats.customers_total', 1)
            ->assertJsonPath('data.stats.projects_total', 1)
            ->assertJsonCount(1, 'data.upcoming_deadlines');
    }
}
