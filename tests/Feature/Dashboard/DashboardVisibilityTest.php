<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Every staff role with dashboard.view gets a dashboard; each part of it is shown only
 * to roles that hold the matching permission. The CRM widgets were removed in Phase 7
 * (decision D12).
 */
class DashboardVisibilityTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_a_product_manager_sees_the_catalog_card_but_no_order_figures(): void
    {
        $this->actingAs($this->productManager())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('New product')
            ->assertDontSee('Orders today')
            ->assertDontSee('Recent activity');
    }

    public function test_staff_without_commerce_permissions_still_get_a_dashboard(): void
    {
        $this->actingAs($this->staff())->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('Orders today')
            ->assertDontSee('Upcoming deadlines');

        $this->actingAsStaffToken($this->staff())
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.commerce', null)
            ->assertJsonMissingPath('data.upcoming_deadlines');
    }

    public function test_a_manager_sees_recent_activity(): void
    {
        $this->actingAs($this->withRole('manager'))->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Recent activity');
    }
}
