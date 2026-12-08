<?php

namespace Tests\Feature\Crm;

use App\Models\User;
use App\Modules\Shared\Services\CrmArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 7: the CRM code is retired (decision D12). Its pages, API endpoints and
 * permissions are gone; its tables and rows are kept, and crm:backup / crm:restore
 * still work on them.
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

    /**
     * Inserts a CRM customer, a project and their log rows the way the removed code
     * stored them. Returns [customerId, projectId].
     *
     * @return array{int, int}
     */
    private function crmRows(): array
    {
        $now = now();
        $customerId = DB::table('customers')->insertGetId([
            'uuid' => (string) Str::uuid(), 'name' => 'Kept Ltd', 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $projectId = DB::table('projects')->insertGetId([
            'uuid' => (string) Str::uuid(), 'customer_id' => $customerId, 'name' => 'Kept project',
            'status' => 'in_progress', 'priority' => 'medium', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('activity_log')->insert([
            ['log_name' => 'customer', 'description' => 'created', 'subject_type' => CrmArchiveService::CRM_SUBJECT_TYPES[0], 'subject_id' => $customerId, 'created_at' => $now, 'updated_at' => $now],
            ['log_name' => 'project', 'description' => 'created', 'subject_type' => CrmArchiveService::CRM_SUBJECT_TYPES[1], 'subject_id' => $projectId, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(), 'type' => CrmArchiveService::CRM_NOTIFICATION_TYPES[0],
            'notifiable_type' => User::class, 'notifiable_id' => 1, 'data' => '{}', 'created_at' => $now, 'updated_at' => $now,
        ]);

        return [$customerId, $projectId];
    }

    public function test_the_crm_pages_and_api_endpoints_are_gone(): void
    {
        $this->assertFalse(Route::has('customers.index'));
        $this->assertFalse(Route::has('projects.index'));
        $this->assertFalse(Route::has('api.admin.customers.index'));

        $admin = $this->withRole('admin');
        $this->actingAs($admin, 'web');
        // /admin/customers now lists the website's customers (shopper accounts), not the CRM.
        $this->get('/admin/customers')->assertOk()->assertSee('All customers');
        $this->get('/admin/customers/create')->assertNotFound();
        $this->get('/admin/projects')->assertNotFound();
        $this->get('/admin/dashboard')->assertOk()
            ->assertDontSee('Overdue projects')
            ->assertDontSee('Upcoming deadlines');

        $this->app['auth']->forgetGuards();
        $this->actingAsStaffToken($admin)->getJson('/api/v1/admin/customers')->assertNotFound();
        $this->actingAsStaffToken($admin)->getJson('/api/v1/admin/projects')->assertNotFound();
    }

    public function test_the_staff_dashboard_api_no_longer_reports_crm_figures(): void
    {
        $this->crmRows();

        $this->actingAsStaffToken($this->withRole('admin'))
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonMissingPath('data.stats.customers_total')
            ->assertJsonMissingPath('data.stats.projects_total')
            ->assertJsonMissingPath('data.upcoming_deadlines')
            ->assertJsonStructure(['data' => ['stats' => ['users_total', 'commerce'], 'recent_activity']]);
    }

    public function test_the_crm_permissions_are_gone_from_every_role(): void
    {
        $this->assertSame(0, Permission::query()->where('name', 'like', 'customers.%')->count());
        $this->assertSame(0, Permission::query()->where('name', 'like', 'projects.%')->count());
        $this->assertTrue(Role::findByName('manager', 'web')->hasPermissionTo('activity.view'));
    }

    public function test_the_migration_deletes_existing_crm_permissions_and_their_grants(): void
    {
        $permission = Permission::findOrCreate('customers.view');
        Role::findByName('manager', 'web')->givePermissionTo($permission);
        $user = $this->withRole('staff');
        $user->givePermissionTo($permission);
        $migration = require database_path('migrations/2026_12_08_700001_remove_crm_permissions.php');

        $migration->up();

        $this->assertSame(0, Permission::query()->where('name', 'customers.view')->count());
        $this->assertSame(0, DB::table('role_has_permissions')->where('permission_id', $permission->id)->count());
        $this->assertSame(0, DB::table('model_has_permissions')->where('permission_id', $permission->id)->count());

        $migration->down();

        $this->assertTrue(Role::findByName('staff', 'web')->hasPermissionTo('projects.update'));
        $this->assertFalse(Role::findByName('staff', 'web')->hasPermissionTo('customers.delete'));
    }

    public function test_the_crm_tables_and_rows_are_kept(): void
    {
        [$customerId, $projectId] = $this->crmRows();

        $this->actingAs($this->withRole('admin'), 'web')->get('/admin/dashboard')->assertOk();

        $this->assertTrue(DB::table('customers')->where('id', $customerId)->exists());
        $this->assertTrue(DB::table('projects')->where('id', $projectId)->exists());
    }

    public function test_the_activity_log_still_lists_crm_entries(): void
    {
        $this->crmRows();

        $this->actingAs($this->withRole('admin'), 'web')->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('(customer)', false);
    }

    public function test_backup_and_restore_the_crm_data(): void
    {
        [$customerId, $projectId] = $this->crmRows();

        $this->artisan('crm:backup', ['directory' => $this->backupDir])
            ->expectsOutput('customers: 1 rows')
            ->expectsOutput('projects: 1 rows')
            ->expectsOutput('activity_log: 2 rows')
            ->expectsOutput('notifications: 1 rows')
            ->assertSuccessful();

        $files = File::files($this->backupDir);
        $this->assertCount(1, $files);
        $backup = json_decode(File::get($files[0]->getPathname()), true);
        $this->assertSame('crm-backup-v1', $backup['format']);
        $this->assertSame('Kept Ltd', $backup['tables']['customers'][0]['name']);

        // A lost row comes back; rows still present are left alone.
        DB::table('projects')->delete();
        DB::table('customers')->where('id', $customerId)->update(['name' => 'Renamed since the backup']);

        $this->artisan('crm:restore', ['file' => $files[0]->getPathname()])
            ->expectsOutput('customers: 0 rows added')
            ->expectsOutput('projects: 1 rows added')
            ->assertSuccessful();

        $this->assertTrue(DB::table('projects')->where('id', $projectId)->exists());
        $this->assertSame('Renamed since the backup', DB::table('customers')->where('id', $customerId)->value('name'));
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
