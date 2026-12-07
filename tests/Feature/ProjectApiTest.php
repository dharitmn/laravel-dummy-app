<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Notification\Notifications\ProjectAssignedNotification;
use App\Modules\Project\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_admin_can_create_project_and_assignee_is_notified(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $assignee = User::factory()->create();
        $customer = Customer::factory()->create();

        $response = $this->actingAsStaffToken($admin)->postJson('/api/v1/admin/projects', [
            'customer_id' => $customer->id,
            'name' => 'Website relaunch',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Website relaunch')
            ->assertJsonPath('data.customer.uuid', $customer->uuid);

        Notification::assertSentTo($assignee, ProjectAssignedNotification::class);
    }

    public function test_due_date_must_not_precede_start_date(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create();

        $this->actingAsStaffToken($admin)->postJson('/api/v1/admin/projects', [
            'customer_id' => $customer->id,
            'name' => 'Bad dates',
            'status' => 'pending',
            'priority' => 'low',
            'start_date' => '2026-09-01',
            'due_date' => '2026-08-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('due_date');
    }

    public function test_projects_can_be_filtered_by_status(): void
    {
        $admin = $this->admin();
        Project::factory()->create(['status' => 'completed']);
        Project::factory()->create(['status' => 'in_progress']);

        $this->actingAsStaffToken($admin)
            ->getJson('/api/v1/admin/projects?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'completed');
    }

    public function test_staff_can_update_only_their_assigned_projects(): void
    {
        $staff = $this->staff();
        $own = Project::factory()->create(['assigned_to' => $staff->id]);
        $foreign = Project::factory()->create();

        $payload = fn (Project $project) => [
            'customer_id' => $project->customer_id,
            'name' => $project->name,
            'status' => 'in_progress',
            'priority' => $project->priority->value,
        ];

        $this->actingAsStaffToken($staff)
            ->putJson("/api/v1/admin/projects/{$own->uuid}", $payload($own))
            ->assertOk();

        $this->actingAsStaffToken($staff)
            ->putJson("/api/v1/admin/projects/{$foreign->uuid}", $payload($foreign))
            ->assertForbidden();
    }
}
