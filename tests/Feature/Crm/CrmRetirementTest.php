<?php

namespace Tests\Feature\Crm;

use App\Livewire\CustomersTable;
use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.7: CRM web retirement behind crm.web_enabled, with a backup and restore
 * of the CRM data (decision D1).
 */
class CrmRetirementTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'crm-backup-test-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDir);

        parent::tearDown();
    }

    private function manager(): User
    {
        return $this->withRole('manager');
    }

    public function test_the_crm_pages_stay_while_the_switch_is_on(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($this->manager(), 'web');

        $this->get('/admin/customers')->assertOk();
        $this->get("/admin/customers/{$customer->id}")->assertOk();
        $this->get('/admin/projects')->assertOk();
        $this->get('/admin/dashboard')->assertSee(route('customers.index'))->assertSee('Overdue projects');
    }

    public function test_turning_the_web_switch_off_hides_pages_links_and_widgets_but_keeps_data_and_api(): void
    {
        $customer = Customer::factory()->create();
        Project::factory()->for($customer)->create();
        $manager = $this->manager();
        config(['crm.web_enabled' => false]);

        $this->actingAs($manager, 'web');
        $this->get('/admin/customers')->assertNotFound();
        $this->get("/admin/customers/{$customer->id}")->assertNotFound();
        $this->post('/admin/customers', ['name' => 'New'])->assertNotFound();
        $this->get('/admin/projects')->assertNotFound();
        $this->get('/admin/dashboard')->assertOk()
            ->assertDontSee(route('customers.index'))
            ->assertDontSee(route('projects.index'))
            ->assertDontSee('Overdue projects');

        Livewire::test(CustomersTable::class)->assertNotFound();

        // The staff app keeps the CRM API until Phase 7.
        $this->app['auth']->forgetGuards();
        $this->actingAsStaffToken($manager)->getJson('/api/v1/admin/customers')->assertOk();
        $this->actingAsStaffToken($manager)->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.stats.customers_total', 1);

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame(1, Project::query()->count());

        // Rollback is the switch.
        config(['crm.web_enabled' => true]);
        $this->app['auth']->forgetGuards();
        $this->actingAs($manager, 'web')->get('/admin/customers')->assertOk();
    }

    public function test_the_api_switch_retires_the_crm_api(): void
    {
        $manager = $this->manager();
        config(['crm.api_enabled' => false]);

        $this->actingAsStaffToken($manager)->getJson('/api/v1/admin/customers')->assertNotFound();
        $this->actingAsStaffToken($manager)->getJson('/api/v1/admin/projects')->assertNotFound();
        $this->actingAsStaffToken($manager)->getJson('/api/v1/admin/dashboard')->assertOk()->assertJsonPath('data.stats.customers_total', null);
    }

    public function test_backup_and_restore_the_crm_data(): void
    {
        $customer = Customer::factory()->create(['name' => 'Kept Ltd']);
        $project = Project::factory()->for($customer)->create();
        $this->assertGreaterThan(0, DB::table('activity_log')->where('log_name', 'customer')->count());

        $this->artisan('crm:backup', ['directory' => $this->backupDir])
            ->expectsOutput('customers: 1 rows')
            ->expectsOutput('projects: 1 rows')
            ->assertSuccessful();

        $files = File::files($this->backupDir);
        $this->assertCount(1, $files);
        $backup = json_decode(File::get($files[0]->getPathname()), true);
        $this->assertSame('crm-backup-v1', $backup['format']);
        $this->assertSame('Kept Ltd', $backup['tables']['customers'][0]['name']);

        // A lost row comes back; rows still present are left alone.
        DB::table('projects')->delete();
        $customer->update(['name' => 'Renamed since the backup']);

        $this->artisan('crm:restore', ['file' => $files[0]->getPathname()])
            ->expectsOutput('customers: 0 rows added')
            ->expectsOutput('projects: 1 rows added')
            ->assertSuccessful();

        $this->assertTrue(Project::query()->whereKey($project->id)->exists());
        $this->assertSame('Renamed since the backup', $customer->fresh()->name);
    }

    public function test_backups_are_refused_inside_the_app_and_bad_files_are_rejected(): void
    {
        $this->artisan('crm:backup', ['directory' => storage_path('app')])
            ->expectsOutputToContain('outside the application folder')
            ->assertFailed();

        File::ensureDirectoryExists($this->backupDir);
        File::put($this->backupDir.'/other.json', '{"hello":"world"}');
        $this->artisan('crm:restore', ['file' => $this->backupDir.'/other.json'])
            ->expectsOutputToContain('is not a CRM backup')
            ->assertFailed();
    }
}
